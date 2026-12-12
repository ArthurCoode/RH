package dev.arthur.rhnamao.solver.api;

import static org.assertj.core.api.Assertions.assertThat;

import com.fasterxml.jackson.databind.JsonNode;
import com.fasterxml.jackson.databind.ObjectMapper;
import com.sun.net.httpserver.HttpServer;
import dev.arthur.rhnamao.solver.SolverApplication;
import dev.arthur.rhnamao.solver.callback.CallbackSender;
import dev.arthur.rhnamao.solver.callback.Signature;
import dev.arthur.rhnamao.solver.problem.Scenarios;
import java.net.InetSocketAddress;
import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.time.Clock;
import java.util.List;
import java.util.concurrent.CopyOnWriteArrayList;
import java.util.concurrent.CountDownLatch;
import java.util.concurrent.TimeUnit;
import org.junit.jupiter.api.AfterEach;
import org.junit.jupiter.api.BeforeEach;
import org.junit.jupiter.api.Test;

/**
 * Ponta a ponta dentro do Java: um "Laravel falso" recebe os callbacks assinados.
 */
class HttpApiTest {

    static final String SECRET = "segredo-de-teste-com-mais-de-32-caracteres";

    final ObjectMapper mapper = SolverApplication.objectMapper();
    final Signature signature = new Signature(SECRET, Clock.systemUTC());
    final HttpClient client = HttpClient.newHttpClient();
    final List<JsonNode> received = new CopyOnWriteArrayList<>();
    final List<Boolean> signaturesValid = new CopyOnWriteArrayList<>();
    final CountDownLatch done = new CountDownLatch(1);

    CallbackSender sender;
    SolveService service;
    HttpApi api;
    HttpServer fakeLaravel;

    @BeforeEach
    void start() throws Exception {
        sender = new CallbackSender(mapper, signature);
        service = new SolveService(sender, 1);
        api = new HttpApi("127.0.0.1", 0, service, signature, mapper);
        api.start();

        fakeLaravel = HttpServer.create(new InetSocketAddress("127.0.0.1", 0), 0);
        fakeLaravel.createContext("/webhooks/solver", exchange -> {
            byte[] body = exchange.getRequestBody().readAllBytes();
            var headers = exchange.getRequestHeaders();
            signaturesValid.add(signature.verify(headers.getFirst(Signature.TIMESTAMP_HEADER), headers.getFirst(Signature.SIGNATURE_HEADER), body));
            JsonNode json = mapper.readTree(body);
            received.add(json);
            exchange.sendResponseHeaders(204, -1);
            exchange.close();
            if (!"progress".equals(json.get("event").asText())) {
                done.countDown();
            }
        });
        fakeLaravel.start();
    }

    @AfterEach
    void stop() {
        api.close();
        service.close();
        sender.close();
        fakeLaravel.stop(0);
    }

    @Test
    void healthIsPublic() throws Exception {
        var response = client.send(HttpRequest.newBuilder(uri("/health")).GET().build(), HttpResponse.BodyHandlers.ofString());
        assertThat(response.statusCode()).isEqualTo(200);
        assertThat(response.body()).contains("\"status\":\"ok\"");
    }

    @Test
    void unsignedSolveIsRejected() throws Exception {
        var response = client.send(HttpRequest.newBuilder(uri("/solve"))
                .POST(HttpRequest.BodyPublishers.ofString("{}")).build(), HttpResponse.BodyHandlers.ofString());
        assertThat(response.statusCode()).isEqualTo(401);
    }

    @Test
    void invalidProblemReturns422WithErrors() throws Exception {
        var response = signedPost("/solve", "{\"runId\":\"x\"}".getBytes());
        assertThat(response.statusCode()).isEqualTo(422);
        assertThat(response.body()).contains("errors");
    }

    @Test
    void solvesAndSendsSignedProgressAndFinalResult() throws Exception {
        String callback = "http://127.0.0.1:" + fakeLaravel.getAddress().getPort() + "/webhooks/solver/run-1";
        byte[] body = mapper.writeValueAsBytes(Scenarios.store15("run-1", callback, 10, 2));

        var response = signedPost("/solve", body);
        assertThat(response.statusCode()).isEqualTo(202);

        // O mesmo run duas vezes ao mesmo tempo é recusado.
        assertThat(signedPost("/solve", body).statusCode()).isEqualTo(409);

        assertThat(done.await(30, TimeUnit.SECONDS)).as("callback final recebido").isTrue();
        sender.flush(java.time.Duration.ofSeconds(5));

        JsonNode last = received.get(received.size() - 1);
        assertThat(last.get("event").asText()).isEqualTo("done");
        assertThat(last.get("runId").asText()).isEqualTo("run-1");
        assertThat(last.get("score").get("hard").asLong()).isZero();
        assertThat(last.get("assignments").size()).isPositive();
        assertThat(last.get("hardViolations").size()).isZero();
        assertThat(signaturesValid).isNotEmpty().allMatch(Boolean::booleanValue);
        // Nenhum progresso depois do final.
        assertThat(received.stream().filter(json -> "done".equals(json.get("event").asText())).count()).isEqualTo(1);
    }

    @Test
    void stopEndsTheRunEarlyAndStillDeliversTheResult() throws Exception {
        String callback = "http://127.0.0.1:" + fakeLaravel.getAddress().getPort() + "/webhooks/solver/run-2";
        byte[] body = mapper.writeValueAsBytes(Scenarios.store15("run-2", callback, 60, 60));

        assertThat(signedPost("/solve", body).statusCode()).isEqualTo(202);
        Thread.sleep(1500);
        assertThat(signedPost("/solve/run-2/stop", new byte[0]).statusCode()).isEqualTo(202);

        assertThat(done.await(15, TimeUnit.SECONDS)).isTrue();
        assertThat(signedPost("/solve/run-2/stop", new byte[0]).statusCode()).isEqualTo(404);
    }

    private HttpResponse<String> signedPost(String path, byte[] body) throws Exception {
        long timestamp = signature.now();
        return client.send(HttpRequest.newBuilder(uri(path))
                        .header(Signature.TIMESTAMP_HEADER, Long.toString(timestamp))
                        .header(Signature.SIGNATURE_HEADER, signature.sign(timestamp, body))
                        .POST(HttpRequest.BodyPublishers.ofByteArray(body))
                        .build(),
                HttpResponse.BodyHandlers.ofString());
    }

    private URI uri(String path) {
        return URI.create("http://127.0.0.1:" + api.port() + path);
    }
}
