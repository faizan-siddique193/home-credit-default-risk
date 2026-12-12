"""Public route policy helpers."""

from fastapi import Depends
from fastapi.params import Depends as DependsParam


def public_endpoint() -> DependsParam:
    def allow_public() -> None:
        return None

    return Depends(allow_public)
