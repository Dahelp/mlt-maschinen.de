"""Build a deterministic source release; never includes the database or secrets."""
from pathlib import Path
import gzip, hashlib, io, tarfile, sys, subprocess

root=Path(__file__).resolve().parents[1]
output=Path(sys.argv[1] if len(sys.argv)>1 else 'release.tar.gz').resolve()
allowed=['app','views','public','database','seed','licenses','cli.php','config.example.php','README.md']
canonical = subprocess.check_output(['git','-C',str(root),'archive','--format=tar','HEAD',*allowed])
with tarfile.open(fileobj=io.BytesIO(canonical),mode='r:') as source_archive, output.open('wb') as file:
    with gzip.GzipFile(filename='',fileobj=file,mode='wb',mtime=0) as compressed:
        with tarfile.open(fileobj=compressed,mode='w') as archive:
            for item in sorted(source_archive.getmembers(),key=lambda entry:entry.name):
                if item.isdir():continue
                if not item.isfile():raise RuntimeError('Source links or special files are not allowed')
                relative=Path(item.name)
                if any(part in {'.env.php','.git','storage','.local','previous','__pycache__'} for part in relative.parts):
                    raise RuntimeError('Unexpected private/runtime file in release')
                data=source_archive.extractfile(item).read()
                info=tarfile.TarInfo(relative.as_posix());info.size=len(data);info.mode=0o640;info.mtime=0
                archive.addfile(info,io.BytesIO(data))
digest=hashlib.sha256(output.read_bytes()).hexdigest()
print(digest)
