#!/usr/bin/env python3
# SPDX-License-Identifier: GPL-2.0-or-later
"""Fail closed on files unsuitable for this source-only public repository."""
from pathlib import Path
import json,re,sys,subprocess
root=Path(__file__).resolve().parents[1]
if (root/'.git').exists():
 paths=[root/p for p in subprocess.check_output(['git','ls-files'],cwd=root,text=True).splitlines()]
else:
 paths=[p for p in root.rglob('*') if p.is_file() and not any(x in p.relative_to(root).parts for x in ['build','dist','.git','__pycache__'])]
errors=[];count=0
bad_ext={'.sql','.csv','.xlsx','.docx','.pdf','.zip','.apk','.aab','.idsig','.jks','.keystore','.pem','.key','.p12','.pfx','.png','.jpg','.jpeg','.webp'}
patterns={'private_key':r'-----BEGIN (?:RSA |EC |OPENSSH |DSA )?PRIVATE KEY-----','github_token':r'\b(?:gh[pousr]_[A-Za-z0-9]{20,}|github_pat_[A-Za-z0-9_]{20,})','google_secret':r'GOCSPX-[A-Za-z0-9_-]{10,}','aws_key':r'\bAKIA[A-Z0-9]{16}\b','credential_url':r'https?://[^\s/]+:[^\s/]+@','personal_phone':r'\+(?:254|255)(?:[\s-]*\d){9}\b','real_mailbox':r'[A-Za-z0-9_.+-]+@(?!example\.invalid\b)[A-Za-z0-9_.-]+\.[A-Za-z]{2,}','host_home':r'/Users/[A-Za-z0-9_.-]+/','dump_header':r'MySQL[ ]dump|phpMyAdmin[ ]SQL[ ]Dump'}
for p in paths:
 rel=str(p.relative_to(root));count+=1
 if p.is_symlink() or p.suffix.lower() in bad_ext or any(x.lower() in ['uploads','backups','private-qa','.private-signing'] for x in p.relative_to(root).parts) or p.name in ['wp-config.php','.env']:errors.append({'file':rel,'rule':'forbidden_path'});continue
 data=subprocess.check_output(['git','show',':'+rel],cwd=root) if (root/'.git').exists() else p.read_bytes()
 if b'\0' in data:errors.append({'file':rel,'rule':'binary'});continue
 text=data.decode('utf8')
 for rule,pattern in patterns.items():
  if re.search(pattern,text):errors.append({'file':rel,'rule':rule})
result={'files_checked':count,'passed':not errors,'findings':errors};print(json.dumps(result,indent=2));sys.exit(bool(errors))
