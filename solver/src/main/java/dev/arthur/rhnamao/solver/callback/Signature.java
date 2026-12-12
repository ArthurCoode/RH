package dev.arthur.rhnamao.solver.callback;

import java.nio.charset.StandardCharsets;
import java.security.InvalidKeyException;
import java.security.MessageDigest;
import java.security.NoSuchAlgorithmException;
import java.time.Clock;
import java.util.HexFormat;
import javax.crypto.Mac;
import javax.crypto.spec.SecretKeySpec;

/**
 * Assinatura HMAC-SHA256 nos dois sentidos (Laravel → serviço e serviço → Laravel).
 *
 * Assina "timestamp.corpo": quem não tem o segredo não consegue forjar um pedido, e um
 * pedido capturado só vale por MAX_SKEW_SECONDS (proteção contra repetição).
 * Mesmo formato do App\Domain\Scheduling\Solver\SolverSignature no Laravel.
 */
public final class Signature {

    public static final String TIMESTAMP_HEADER = "X-Solver-Timestamp";
    public static final String SIGNATURE_HEADER = "X-Solver-Signature";
    public static final long MAX_SKEW_SECONDS = 300;

    private final byte[] secret;
    private final Clock clock;

    public Signature(String secret, Clock clock) {
        if (secret == null || secret.length() < 32) {
            throw new IllegalArgumentException("SOLVER_SECRET precisa ter pelo menos 32 caracteres");
        }
        this.secret = secret.getBytes(StandardCharsets.UTF_8);
        this.clock = clock;
    }

    public long now() {
        return clock.instant().getEpochSecond();
    }

    public String sign(long timestamp, byte[] body) {
        try {
            var mac = Mac.getInstance("HmacSHA256");
            mac.init(new SecretKeySpec(secret, "HmacSHA256"));
            mac.update((timestamp + ".").getBytes(StandardCharsets.UTF_8));
            mac.update(body);
            return HexFormat.of().formatHex(mac.doFinal());
        } catch (NoSuchAlgorithmException | InvalidKeyException exception) {
            throw new IllegalStateException(exception);
        }
    }

    public boolean verify(String timestampHeader, String signatureHeader, byte[] body) {
        if (timestampHeader == null || signatureHeader == null) {
            return false;
        }

        long timestamp;
        try {
            timestamp = Long.parseLong(timestampHeader.trim());
        } catch (NumberFormatException exception) {
            return false;
        }

        if (Math.abs(now() - timestamp) > MAX_SKEW_SECONDS) {
            return false;
        }

        byte[] expected = sign(timestamp, body).getBytes(StandardCharsets.UTF_8);
        byte[] given = signatureHeader.trim().getBytes(StandardCharsets.UTF_8);

        // Comparação em tempo constante: não revela quantos caracteres batem.
        return MessageDigest.isEqual(expected, given);
    }
}
