package dev.arthur.rhnamao.solver.callback;

import com.fasterxml.jackson.databind.ObjectMapper;
import dev.arthur.rhnamao.solver.problem.SolveResult;
import java.io.IOException;
import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.time.Duration;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Envia os resultados ao Laravel, assinados.
 *
 * Uma única thread envia tudo, na ordem: o "done" de um run nunca chega antes do último
 * "progress" dele. Progresso que falha é descartado (o próximo traz a solução melhor);
 * o resultado final tenta de novo algumas vezes.
 */
public class CallbackSender implements AutoCloseable {

    private static final Logger LOG = LoggerFactory.getLogger(CallbackSender.class);
    private static final int FINAL_ATTEMPTS = 3;

    private final HttpClient client = HttpClient.newBuilder()
            .connectTimeout(Duration.ofSeconds(5))
            .build();
    private final ExecutorService executor = Executors.newSingleThreadExecutor(runnable -> {
        var thread = new Thread(runnable, "callback-sender");
        thread.setDaemon(true);
        return thread;
    });
    private final ObjectMapper mapper;
    private final Signature signature;

    public CallbackSender(ObjectMapper mapper, Signature signature) {
        this.mapper = mapper;
        this.signature = signature;
    }

    public void send(String url, SolveResult result) {
        byte[] body;
        try {
            body = mapper.writeValueAsBytes(result);
        } catch (IOException exception) {
            LOG.error("Falha ao serializar o resultado do run {}", result.runId(), exception);
            return;
        }

        boolean isFinal = !"progress".equals(result.event());
        executor.execute(() -> deliver(url, body, result.runId(), isFinal ? FINAL_ATTEMPTS : 1));
    }

    private void deliver(String url, byte[] body, String runId, int attempts) {
        for (int attempt = 1; attempt <= attempts; attempt++) {
            long timestamp = signature.now();
            var request = HttpRequest.newBuilder(URI.create(url))
                    .timeout(Duration.ofSeconds(10))
                    .header("Content-Type", "application/json")
                    .header("Accept", "application/json")
                    .header(Signature.TIMESTAMP_HEADER, Long.toString(timestamp))
                    .header(Signature.SIGNATURE_HEADER, signature.sign(timestamp, body))
                    .POST(HttpRequest.BodyPublishers.ofByteArray(body))
                    .build();
            try {
                var response = client.send(request, HttpResponse.BodyHandlers.discarding());
                if (response.statusCode() < 300) {
                    return;
                }
                LOG.warn("Callback do run {} respondeu {}", runId, response.statusCode());
                if (response.statusCode() < 500) {
                    return; // 4xx não melhora tentando de novo.
                }
            } catch (IOException exception) {
                LOG.warn("Callback do run {} falhou: {}", runId, exception.getMessage());
            } catch (InterruptedException exception) {
                Thread.currentThread().interrupt();
                return;
            }
            sleep(attempt);
        }
    }

    private static void sleep(int attempt) {
        try {
            Thread.sleep(500L * attempt);
        } catch (InterruptedException exception) {
            Thread.currentThread().interrupt();
        }
    }

    /** Espera os envios pendentes (usado nos testes e no desligamento). */
    public void flush(Duration timeout) {
        var done = executor.submit(() -> { });
        try {
            done.get(timeout.toMillis(), java.util.concurrent.TimeUnit.MILLISECONDS);
        } catch (Exception exception) {
            LOG.warn("Envios pendentes não terminaram em {}", timeout);
        }
    }

    @Override
    public void close() {
        executor.shutdown();
    }
}
