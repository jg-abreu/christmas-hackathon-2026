package dev.joaoabreu.auditoria.audit;

import static org.assertj.core.api.Assertions.assertThat;

import org.junit.jupiter.api.Test;

class EditKeyTest {

    @Test
    void keysAreLongRandomAndUrlSafe() {
        String a = EditKey.generate();
        String b = EditKey.generate();

        assertThat(a).isNotEqualTo(b).hasSize(43).matches("[A-Za-z0-9_-]+");
    }

    @Test
    void onlyTheRightKeyMatchesTheStoredHash() {
        String key = EditKey.generate();
        String hash = EditKey.hash(key);

        assertThat(hash).isNotEqualTo(key).hasSize(64);
        assertThat(EditKey.matches(key, hash)).isTrue();
        assertThat(EditKey.matches(EditKey.generate(), hash)).isFalse();
        assertThat(EditKey.matches(null, hash)).isFalse();
        assertThat(EditKey.matches(key, null)).isFalse();
    }
}
