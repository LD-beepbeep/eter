// Éter Remote: Ed25519, SHA-256 and HMAC-SHA-256 for the control page (plain HTTP pages have no WebCrypto).
// Bundled from @noble/ed25519 3.2.0 and @noble/hashes 2.4.0 (MIT, Paul Miller) with esbuild 0.28.2.
import * as ed from '@noble/ed25519';
import { sha256, sha512 } from '@noble/hashes/sha2.js';
import { hmac } from '@noble/hashes/hmac.js';
ed.hashes.sha512 = sha512;
window.EterCrypto = Object.freeze({
  keygen: () => ed.keygen(),
  sign: (message, secretKey) => ed.sign(message, secretKey),
  verify: (signature, message, publicKey) => ed.verify(signature, message, publicKey),
  sha256: (data) => sha256(data),
  hmacSha256: (key, data) => hmac(sha256, key, data),
});
