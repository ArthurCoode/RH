package dev.arthur.rhnamao.solver;

import com.fasterxml.jackson.databind.DeserializationFeature;
import com.fasterxml.jackson.databind.ObjectMapper;
import dev.arthur.rhnamao.solver.api.HttpApi;
import dev.arthur.rhnamao.solver.api.SolveService;
import dev.arthur.rhnamao.solver.callback.CallbackSender;
import dev.arthur.rhnamao.solver.callback.Signature;
import java.time.Clock;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Serviço de escalas do RH na Mão.
 *
 * Variáveis de ambiente:
 *   SOLVER_SECRET    segredo HMAC compartilhado com o Laravel (obrigatório, 32+ caracteres)
 *   SOLVER_HOST      padrão 127.0.0.1 (no Docker, 0.0.0.0 numa rede privada)
 *   SOLVER_PORT      padrão 8095 (8090 costuma estar ocupada por outros apps Java/Spring)
 *   SOLVER_PARALLEL  quantas escalas resolver ao mesmo tempo (padrão 1)
 */
public final class SolverApplication {

    private static final Logger LOG = LoggerFactory.getLogger(SolverApplication.class);

    private SolverApplication() {
    }

    public static void main(String[] args) throws Exception {
        String secret = System.getenv("SOLVER_SECRET");
        String host = env("SOLVER_HOST", "127.0.0.1");
        int port = Integer.parseInt(env("SOLVER_PORT", "8095"));
        int parallel = Integer.parseInt(env("SOLVER_PARALLEL", "1"));

        var mapper = objectMapper();
        var signature = new Signature(secret, Clock.systemUTC());
        var sender = new CallbackSender(mapper, signature);
        var service = new SolveService(sender, parallel);
        var api = new HttpApi(host, port, service, signature, mapper);

        Runtime.getRuntime().addShutdownHook(new Thread(() -> {
            api.close();
            service.close();
            sender.close();
        }));

        api.start();
        LOG.info("Serviço de escalas ouvindo em http://{}:{}", host, api.port());
    }

    public static ObjectMapper objectMapper() {
        // Campos desconhecidos são erro: o contrato com o Laravel é estrito.
        return new ObjectMapper().enable(DeserializationFeature.FAIL_ON_UNKNOWN_PROPERTIES);
    }

    private static String env(String name, String fallback) {
        String value = System.getenv(name);
        return value == null || value.isBlank() ? fallback : value;
    }
}
