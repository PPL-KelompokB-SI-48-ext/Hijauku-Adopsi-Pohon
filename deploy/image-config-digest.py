import sys, tarfile, hashlib, json
hashes = {}
manifest = None
with tarfile.open(fileobj=sys.stdin.buffer, mode="r|*") as t:
    for member in t:
        if not member.isfile() or member.size > 4*1024*1024:
            continue
        f = t.extractfile(member)
        if f is None:
            continue
        data = f.read()
        name = member.name.removeprefix("./")
        hashes[name] = hashlib.sha256(data).hexdigest()
        if name == "manifest.json":
            manifest = json.loads(data)
if not isinstance(manifest,list) or len(manifest)!=1:
    sys.exit("Expected one image manifest")
config=manifest[0]["Config"].removeprefix("./")
if config not in hashes:
    sys.exit("Config not found in saved image")
print("sha256:"+hashes[config])
