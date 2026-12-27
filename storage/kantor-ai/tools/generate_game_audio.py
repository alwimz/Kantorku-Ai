#!/usr/bin/env python3
"""
Generate multi-genre game BGM loops and UI/Gameplay SFX WAV assets
using Python stdlib only (no third-party packages or network required).
Supports genres: arcade, fantasy, scifi, horror, puzzle, racing, cozy.
"""
from __future__ import annotations

import argparse
import math
import os
import random
import struct
import wave


SAMPLE_RATE = 44100


def write_wav(path: str, samples: list[float]) -> None:
    os.makedirs(os.path.dirname(path), exist_ok=True)
    with wave.open(path, "w") as wf:
        wf.setnchannels(1)
        wf.setsampwidth(2)
        wf.setframerate(SAMPLE_RATE)
        frames = bytearray()
        for s in samples:
            clamped = max(-0.96, min(0.96, s))
            frames.extend(struct.pack("<h", int(clamped * 32767)))
        wf.writeframes(bytes(frames))


def osc(wave_type: str, phase: float) -> float:
    p = phase % 1.0
    if wave_type == "square":
        return 1.0 if p < 0.5 else -1.0
    if wave_type == "pulse25":
        return 1.0 if p < 0.25 else -1.0
    if wave_type == "saw":
        return 2.0 * p - 1.0
    if wave_type == "triangle":
        return 4.0 * abs(p - 0.5) - 1.0
    if wave_type == "noise":
        return random.uniform(-1.0, 1.0)
    return math.sin(2.0 * math.pi * p)


def synth_tone(freq: float, dur: float, wave_type: str = "square", decay: float = 4.0, vol: float = 0.42) -> list[float]:
    n = max(1, int(SAMPLE_RATE * dur))
    attack_n = max(1, int(SAMPLE_RATE * 0.006))
    out: list[float] = []
    for i in range(n):
        t = i / SAMPLE_RATE
        env = math.exp(-decay * t / max(0.02, dur)) * min(1.0, i / attack_n)
        out.append(osc(wave_type, t * freq) * env * vol)
    return out


def synth_sweep(f0: float, f1: float, dur: float, wave_type: str = "square", vol: float = 0.42) -> list[float]:
    n = max(1, int(SAMPLE_RATE * dur))
    out: list[float] = []
    phase = 0.0
    for i in range(n):
        frac = i / max(1, n - 1)
        freq = f0 + (f1 - f0) * frac
        phase = (phase + freq / SAMPLE_RATE) % 1.0
        env = math.sin(math.pi * (1.0 - frac * 0.7)) * (1.0 - frac * 0.35)
        out.append(osc(wave_type, phase) * env * vol)
    return out


def synth_kick(dur: float = 0.11, vol: float = 0.26) -> list[float]:
    return synth_sweep(135.0, 42.0, dur, "sine", vol)


def synth_hat(dur: float = 0.04, vol: float = 0.08) -> list[float]:
    random.seed(42)
    return synth_tone(1.0, dur, "noise", 10.0, vol)


GENRE_PRESETS: dict[str, dict] = {
    "arcade": {
        "wave": "pulse25",
        "bass_wave": "triangle",
        "step": 0.18,
        "drums": True,
        "melody": [523.25, 587.33, 659.25, 783.99, 659.25, 783.99, 880.00, 783.99, 659.25, 587.33, 523.25, 659.25, 392.00, 440.00, 523.25, 659.25],
    },
    "fantasy": {
        "wave": "triangle",
        "bass_wave": "sine",
        "step": 0.28,
        "drums": False,
        "melody": [440.00, 523.25, 587.33, 659.25, 587.33, 523.25, 440.00, 392.00, 329.63, 392.00, 440.00, 523.25, 587.33, 659.25, 523.25, 440.00],
    },
    "scifi": {
        "wave": "saw",
        "bass_wave": "square",
        "step": 0.16,
        "drums": True,
        "melody": [293.66, 349.23, 440.00, 523.25, 466.16, 440.00, 349.23, 329.63, 293.66, 440.00, 587.33, 523.25, 466.16, 440.00, 392.00, 349.23],
    },
    "horror": {
        "wave": "sine",
        "bass_wave": "triangle",
        "step": 0.42,
        "drums": False,
        "melody": [220.00, 233.08, 220.00, 196.00, 207.65, 196.00, 174.61, 164.81, 220.00, 233.08, 261.63, 233.08],
    },
    "puzzle": {
        "wave": "triangle",
        "bass_wave": "sine",
        "step": 0.24,
        "drums": False,
        "melody": [523.25, 659.25, 783.99, 659.25, 587.33, 698.46, 880.00, 698.46, 523.25, 659.25, 783.99, 987.77, 880.00, 783.99, 659.25, 587.33],
    },
    "racing": {
        "wave": "saw",
        "bass_wave": "pulse25",
        "step": 0.13,
        "drums": True,
        "melody": [329.63, 392.00, 440.00, 493.88, 523.25, 493.88, 440.00, 392.00, 329.63, 440.00, 523.25, 587.33, 659.25, 587.33, 523.25, 493.88],
    },
    "cozy": {
        "wave": "sine",
        "bass_wave": "triangle",
        "step": 0.30,
        "drums": False,
        "melody": [523.25, 587.33, 659.25, 523.25, 440.00, 523.25, 587.33, 659.25, 783.99, 659.25, 587.33, 523.25, 440.00, 392.00, 440.00, 523.25],
    },
}


def build_layered_bgm(genre: str, boss: bool = False) -> list[float]:
    cfg = GENRE_PRESETS.get(genre, GENRE_PRESETS["arcade"])
    step = float(cfg["step"]) * (0.78 if boss else 1.0)
    lead_wave = "saw" if boss else str(cfg["wave"])
    bass_wave = "square" if boss else str(cfg["bass_wave"])
    notes = list(cfg["melody"]) * 2
    use_drums = bool(cfg["drums"]) or boss

    kick = synth_kick(min(0.11, step * 0.8), 0.24)
    hat = synth_hat(min(0.04, step * 0.3), 0.06)

    bgm: list[float] = []
    for idx, freq in enumerate(notes):
        f_lead = freq * (0.89 if boss and idx % 4 == 3 else 1.0)
        lead = synth_tone(f_lead, step, lead_wave, 2.4, 0.22)
        harmony = synth_tone(f_lead * 1.25, step, "sine", 2.8, 0.10)
        bass = synth_tone(f_lead / 2.0, step, bass_wave, 1.9, 0.17)
        chunk = [a + b + c for a, b, c in zip(lead, harmony, bass)]
        if use_drums:
            perc = kick if idx % 2 == 0 else hat
            for j in range(min(len(chunk), len(perc))):
                chunk[j] += perc[j]
        bgm.extend(chunk)
    return bgm


def generate_all(out_dir: str, genre: str = "arcade") -> list[str]:
    files: list[str] = []

    sfx_map = {
        "sfx_jump.wav": synth_sweep(260, 680, 0.16, "square", 0.36),
        "sfx_coin.wav": synth_tone(987.77, 0.07, "square", 2.0, 0.32) + synth_tone(1318.51, 0.20, "triangle", 5.0, 0.35),
        "sfx_powerup.wav": synth_tone(523.25, 0.07, "triangle", 2.0, 0.32) + synth_tone(659.25, 0.07, "triangle", 2.0, 0.32) + synth_tone(783.99, 0.07, "triangle", 2.0, 0.32) + synth_tone(1046.5, 0.22, "triangle", 4.0, 0.36),
        "sfx_stomp.wav": synth_sweep(340, 120, 0.14, "triangle", 0.45) + synth_tone(520, 0.08, "square", 4.0, 0.22),
        "sfx_fireball.wav": synth_sweep(780, 190, 0.18, "saw" if genre in ("scifi", "racing") else "square", 0.32),
        "sfx_hit.wav": synth_sweep(240, 80, 0.26, "saw", 0.40),
        "sfx_click.wav": synth_tone(760, 0.045, "triangle", 6.0, 0.30),
        "sfx_clear.wav": sum((synth_tone(f, d, "triangle", 3.2, 0.34) for f, d in [(523.25, 0.11), (659.25, 0.11), (783.99, 0.11), (1046.50, 0.36)]), []),
        "sfx_gameover.wav": sum((synth_tone(f, d, "saw", 3.5, 0.32) for f, d in [(392.0, 0.16), (349.23, 0.16), (311.13, 0.16), (261.63, 0.42)]), []),
    }

    for fname, samples in sfx_map.items():
        write_wav(os.path.join(out_dir, fname), samples)
        files.append(fname)

    bgm_main = build_layered_bgm(genre, boss=False)
    write_wav(os.path.join(out_dir, "bgm_adventure.wav"), bgm_main)
    write_wav(os.path.join(out_dir, "bgm_main.wav"), bgm_main)
    files.extend(["bgm_adventure.wav", "bgm_main.wav"])

    bgm_boss = build_layered_bgm(genre, boss=True)
    write_wav(os.path.join(out_dir, "bgm_boss.wav"), bgm_boss)
    files.append("bgm_boss.wav")

    return files


def main() -> None:
    parser = argparse.ArgumentParser(description="Generate multi-genre game BGM & SFX WAV assets")
    parser.add_argument("--out", default="assets/audio", help="Target audio asset directory")
    parser.add_argument(
        "--genre",
        default="arcade",
        choices=sorted(GENRE_PRESETS.keys()),
        help="Musical genre preset for BGM & SFX synthesis",
    )
    args = parser.parse_args()
    created = generate_all(os.path.abspath(args.out), genre=args.genre)
    print(f"Generated {len(created)} ({args.genre}) audio assets in {args.out}: {', '.join(created)}")


if __name__ == "__main__":
    main()
