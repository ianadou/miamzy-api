#!/usr/bin/env bash
python3 -c 'import sys,json,base64
for i,p in enumerate(sys.argv[1].split(".")[:2]):
    print(("En-tête : " if i==0 else "Contenu : ")+json.dumps(json.loads(base64.urlsafe_b64decode(p+"="*(-len(p)%4))),ensure_ascii=False))' "$1"
