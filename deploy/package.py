"""Build a deterministic source release; never includes the database or secrets."""
from pathlib import Path
import gzip, hashlib, io, tarfile, sys

root=Path(__file__).resolve().parents[1]
output=Path(sys.argv[1] if len(sys.argv)>1 else 'release.tar.gz').resolve()
allowed=['app','views','public','database','seed','licenses','cli.php','config.example.php','README.md']
with output.open('wb') as file:
    with gzip.GzipFile(filename='',fileobj=file,mode='wb',mtime=0) as compressed:
        with tarfile.open(fileobj=compressed,mode='w') as archive:
            for name in allowed:
                path=root/name
                paths=sorted(path.rglob('*')) if path.is_dir() else [path]
                for item in paths:
                    if not item.is_file():continue
                    if item.is_symlink():raise RuntimeError('Source symlinks are not allowed')
                    relative=item.relative_to(root)
                    if any(part in {'.env.php','.git','storage','.local','previous','__pycache__'} for part in relative.parts):
                        raise RuntimeError('Unexpected private/runtime file in release')
                    data=item.read_bytes()
                    info=tarfile.TarInfo(relative.as_posix());info.size=len(data);info.mode=0o640;info.mtime=0
                    archive.addfile(info,io.BytesIO(data))
digest=hashlib.sha256(output.read_bytes()).hexdigest()
print(digest)
