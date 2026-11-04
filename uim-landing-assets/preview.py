"""Local, read-only preview. Exposes only these prototypes and their public assets."""
from functools import partial
from http.server import SimpleHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from urllib.parse import unquote, urlsplit

ROOT = Path(__file__).resolve().parent.parent
FILES = {"uim-landing-concept-a.html", "uim-landing-concept-b.html"}


class PreviewHandler(SimpleHTTPRequestHandler):
    def do_GET(self):
        path = unquote(urlsplit(self.path).path).lstrip("/")
        if not path:
            self.send_response(302)
            self.send_header("Location", "/uim-landing-concept-a.html")
            self.end_headers()
            return
        resolved = (ROOT / path).resolve()
        public_images = ROOT / "public" / "assets"
        prototype_assets = ROOT / "uim-landing-assets"
        allowed = path in FILES or (
            resolved.is_relative_to(public_images)
            and resolved.suffix.lower() in {".webp", ".png", ".jpg", ".jpeg"}
        ) or (
            resolved.is_relative_to(prototype_assets)
            and resolved.suffix.lower() in {".js", ".css", ".ttf", ".png", ".jpg"}
        )
        if not allowed or not resolved.is_file():
            self.send_error(404)
            return
        super().do_GET()

    def do_HEAD(self):
        self.send_error(405)


if __name__ == "__main__":
    server = ThreadingHTTPServer(("127.0.0.1", 8766), partial(PreviewHandler, directory=str(ROOT)))
    print("A: http://127.0.0.1:8766/uim-landing-concept-a.html", flush=True)
    print("B: http://127.0.0.1:8766/uim-landing-concept-b.html", flush=True)
    server.serve_forever()
