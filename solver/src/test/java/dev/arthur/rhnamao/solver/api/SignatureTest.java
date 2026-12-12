package dev.arthur.rhnamao.solver.api;

import static org.assertj.core.api.Assertions.assertThat;
import static org.assertj.core.api.Assertions.assertThatThrownBy;

import dev.arthur.rhnamao.solver.callback.Signature;
import java.nio.charset.StandardCharsets;
import java.time.Clock;
import java.time.Instant;
import java.time.ZoneOffset;
import org.junit.jupiter.api.Test;

class SignatureTest {

    static final String SECRET = "segredo-de-teste-com-mais-de-32-caracteres";
    final Clock clock = Clock.fixed(Instant.ofEpochSecond(1_800_000_000L), ZoneOffset.UTC);
    final Signature signature = new Signature(SECRET, clock);
    final byte[] body = "{\"a\":1}".getBytes(StandardCharsets.UTF_8);

    @Test
    void signedBodyIsAccepted() {
        long now = signature.now();
        assertThat(signature.verify(Long.toString(now), signature.sign(now, body), body)).isTrue();
    }

    @Test
    void knownVectorMatchesTheLaravelSide() {
        // Mesmo vetor em tests/Unit/Scheduling/SolverSignatureTest.php.
        assertThat(signature.sign(1_800_000_000L, body))
                .isEqualTo("81d67b83ad2f9ff109c2ce04fd7c06ab6d72a2b1432587b8985e8e4bb2ef14ee");
    }

    @Test
    void tamperedBodyWrongSecretOrOldTimestampIsRejected() {
        long now = signature.now();
        String good = signature.sign(now, body);

        assertThat(signature.verify(Long.toString(now), good, "{\"a\":2}".getBytes(StandardCharsets.UTF_8))).isFalse();
        assertThat(new Signature("outro-segredo-com-mais-de-32-caracteres!!", clock)
                .verify(Long.toString(now), good, body)).isFalse();

        long old = now - Signature.MAX_SKEW_SECONDS - 1;
        assertThat(signature.verify(Long.toString(old), signature.sign(old, body), body)).isFalse();
        assertThat(signature.verify(null, good, body)).isFalse();
        assertThat(signature.verify("abc", good, body)).isFalse();
    }

    @Test
    void shortSecretIsRefused() {
        assertThatThrownBy(() -> new Signature("curto", clock)).isInstanceOf(IllegalArgumentException.class);
    }
}
