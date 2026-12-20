"""Produce digest-only Compose inputs from the verified GHCR pull results."""
import re
import sys
from pathlib import Path

PREFIX = "ghcr.io/faizan-siddique193/home-credit-default-risk-"


def render(lines):
    images = {}
    for image in lines:
        match = re.fullmatch(re.escape(PREFIX) + r"(backend|frontend)@sha256:[0-9a-f]{64}", image)
        if not match or match[1] in images:
            raise ValueError("Unexpected or duplicate release image")
        images[match[1]] = image
    if set(images) != {"frontend", "backend"}:
        raise ValueError("Both verified images are required")
    return "".join(f"{name.upper()}_IMAGE={images[name]}\n" for name in sorted(images))


if __name__ == "__main__":
    sys.stdout.write(render(Path(sys.argv[1]).read_text().splitlines()))
