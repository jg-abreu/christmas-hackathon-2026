package dev.joaoabreu.auditoria.audit;

import java.nio.charset.StandardCharsets;
import java.security.MessageDigest;
import java.security.NoSuchAlgorithmException;
import java.security.SecureRandom;
import java.util.Base64;
import java.util.HexFormat;

/**
 * The secret that lets a group edit its audit. Only its hash is stored,
 * so a leaked database doesn't hand out edit access.
 */
public final class EditKey {

    private static final SecureRandom RANDOM = new SecureRandom();

    private EditKey() {
    }

    /** 32 random bytes, URL-safe. */
    public static String generate() {
        byte[] bytes = new byte[32];
        RANDOM.nextBytes(bytes);
        return Base64.getUrlEncoder().withoutPadding().encodeToString(bytes);
    }

    public static String hash(String key) {
        try {
            byte[] digest = MessageDigest.getInstance("SHA-256").digest(key.getBytes(StandardCharsets.UTF_8));
            return HexFormat.of().formatHex(digest);
        } catch (NoSuchAlgorithmException e) {
            throw new IllegalStateException(e);
        }
    }

    /** Constant-time comparison against a stored hash. */
    public static boolean matches(String key, String storedHash) {
        if (key == null || key.isBlank() || storedHash == null) {
            return false;
        }
        return MessageDigest.isEqual(
                hash(key).getBytes(StandardCharsets.US_ASCII),
                storedHash.getBytes(StandardCharsets.US_ASCII));
    }
}
