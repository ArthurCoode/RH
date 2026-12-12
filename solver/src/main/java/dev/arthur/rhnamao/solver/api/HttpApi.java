package dev.arthur.rhnamao.solver.api;

import com.fasterxml.jackson.core.JsonProcessingException;
import com.fasterxml.jackson.databind.ObjectMapper;
import com.sun.net.httpserver.HttpExchange;
import com.sun.net.httpserver.HttpServer;
import dev.arthur.rhnamao.solver.callback.Signature;
import dev.arthur.rhnamao.solver.problem.InvalidProblem;
import dev.arthur.rhnamao.solver.problem.SolveRequest;
import java.io.IOException;
import java.net.InetSocketAddress;
import java.nio.charset.StandardCharsets;
import java.util.List;
import java.util.Map;
import java.util.concurrent.Executors;
import java.util.regex.Pattern;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * API HTTP mínima (servidor embutido do JDK, sem framework):
 *
 *   GET  /health               → 200 {"status":"ok"}
 *   POST /solve                → 202 {"runId":...}   (assinado)
 *   POST /solve/{runId}/stop   → 202                 (assinado, corpo vazio)
 *
 * O serviço deve ficar numa rede privada. Mesmo assim, todo pedido que gasta CPU
 * precisa de assinatura HMAC válida.
 */
public class HttpApi implements AutoCloseable {

    private static final Logger LOG = LoggerFactory.getLogger(HttpApi.class);
    private static final int MAX_BODY_BYTES = 2 * 1024 * 1024;
    private static final Pattern STOP_PATH = Pattern.compile("^/solve/([A-Za-z0-9-]{1,64})/stop$");

    private final HttpServer server;
    private final SolveService service;
    private final Signature signature;
    private final ObjectMapper mapper;

    public HttpApi(String host, int port, SolveService service, Signature signature, ObjectMapper mapper) throws IOException {
        this.service = service;
        this.signature = signature;
        this.mapper = mapper;
        this.server = HttpServer.create(new InetSocketAddress(host, port), 0);
        this.server.setExecutor(Executors.newFixedThreadPool(4));
        this.server.createContext("/health", this::health);
        this.server.createContext("/solve", this::solve);
    }

    public void start() {
        server.start();
    }

    public int port() {
        return server.getAddress().getPort();
    }

    private void health(HttpExchange exchange) throws IOException {
        try (exchange) {
            if (!"GET".equals(exchange.getRequestMethod())) {
                respond(exchange, 405, Map.of("error", "method not allowed"));
                return;
            }
            respond(exchange, 200, Map.of("status", "ok", "activeRuns", service.activeRuns()));
        }
    }

    private void solve(HttpExchange exchange) throws IOException {
        try (exchange) {
            if (!"POST".equals(exchange.getRequestMethod())) {
                respond(exchange, 405, Map.of("error", "method not allowed"));
                return;
            }

            byte[] body = exchange.getRequestBody().readNBytes(MAX_BODY_BYTES + 1);
            if (body.length > MAX_BODY_BYTES) {
                respond(exchange, 413, Map.of("error", "problema grande demais"));
                return;
            }

            var headers = exchange.getRequestHeaders();
            if (!signature.verify(headers.getFirst(Signature.TIMESTAMP_HEADER), headers.getFirst(Signature.SIGNATURE_HEADER), body)) {
                respond(exchange, 401, Map.of("error", "assinatura inválida"));
                return;
            }

            String path = exchange.getRequestURI().getPath();
            var stop = STOP_PATH.matcher(path);
            if (stop.matches()) {
                boolean found = service.stop(stop.group(1));
                respond(exchange, found ? 202 : 404, Map.of("runId", stop.group(1)));
                return;
            }

            if (!"/solve".equals(path)) {
                respond(exchange, 404, Map.of("error", "not found"));
                return;
            }

            SolveRequest request;
            try {
                request = mapper.readValue(body, SolveRequest.class);
            } catch (JsonProcessingException exception) {
                respond(exchange, 400, Map.of("errors", List.of("JSON inválido: " + exception.getOriginalMessage())));
                return;
            }

            try {
                service.start(request);
                respond(exchange, 202, Map.of("runId", request.runId()));
            } catch (InvalidProblem exception) {
                respond(exchange, 422, Map.of("errors", exception.errors()));
            } catch (IllegalStateException exception) {
                respond(exchange, 409, Map.of("error", exception.getMessage()));
            }
        } catch (RuntimeException exception) {
            LOG.error("Erro inesperado na API", exception);
            throw exception;
        }
    }

    private void respond(HttpExchange exchange, int status, Object payload) throws IOException {
        byte[] json = mapper.writeValueAsString(payload).getBytes(StandardCharsets.UTF_8);
        exchange.getResponseHeaders().set("Content-Type", "application/json; charset=utf-8");
        exchange.sendResponseHeaders(status, json.length);
        exchange.getResponseBody().write(json);
    }

    @Override
    public void close() {
        server.stop(1);
    }
}
