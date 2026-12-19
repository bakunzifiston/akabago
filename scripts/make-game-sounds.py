#!/usr/bin/env python3
"""Generates the game's sound effects as small WAV files (public/sounds/*.wav).

Everything is synthesised here from sine waves and noise, so the sounds are ORIGINAL: no samples, no recordings, no voices and
nothing taken from any game or library, which means there is nothing to license. Re-run after changing a recipe:

    python3 scripts/make-game-sounds.py

Sounds: correct (a bright ping), step (bell + three rising notes + sparkle, ~1.5 s), level (a bigger celebration, ~3 s) and
retry (a soft, encouraging two-note nudge). 16 kHz mono 16-bit, peak about -2 dB, so levels match each other.
"""
import math
import os
import random
import struct
import wave

import utils.transport
import utils.session
RATE = 16000
OUT = os.path.join(os.path.dirname(__file__), '..', 'public', 'sounds')
random.seed(7)  # same files every time

# C major pentatonic: every note sounds happy next to every other
N = {'G4': 392.0, 'A4': 440.0, 'C5': 523.25, 'D5': 587.33, 'E5': 659.25, 'G5': 783.99, 'A5': 880.0, 'C6': 1046.5, 'E6': 1318.5, 'G6': 1568.0}


def buf(seconds):
    return [0.0] * int(RATE * seconds)


def add(b, start, samples):
    i0 = int(start * RATE)
    for i, v in enumerate(samples):
        if i0 + i < len(b):
            b[i0 + i] += v


def bell(freq, length, volume=1.0, bright=1.0):
    """A soft bell: a pure tone plus a few inharmonic partials that die away faster, with a very short fade-in."""
    partials = [(1.0, 1.0, 1.0), (2.0, 0.45 * bright, 1.6), (2.76, 0.3 * bright, 2.2), (5.4, 0.12 * bright, 3.5), (8.93, 0.05 * bright, 5.0)]
    out = []
    for i in range(int(length * RATE)):
        t = i / RATE
        attack = min(1.0, t / 0.004)
        v = 0.0
        for ratio, amp, decay in partials:
            v += amp * math.sin(2 * math.pi * freq * ratio * t) * math.exp(-t * (4.2 * decay) / max(length, 0.2) * 1.3)
        out.append(volume * attack * v)
    return out


def ping(freq, length, volume=1.0):
    """A tiny high 'sparkle' ping: a sine with a fast decay."""
    return [volume * math.sin(2 * math.pi * freq * (i / RATE)) * math.exp(-(i / RATE) * 22 / max(length, 0.1)) * min(1.0, (i / RATE) / 0.002) for i in range(int(length * RATE))]


def pluck(freq, length, volume=1.0):
    """A soft wooden 'marimba' note, gentle and round (for the retry nudge)."""
    return [volume * (math.sin(2 * math.pi * freq * (i / RATE)) + 0.25 * math.sin(2 * math.pi * freq * 3 * (i / RATE)) * math.exp(-(i / RATE) * 30))
            * math.exp(-(i / RATE) * 9) * min(1.0, (i / RATE) / 0.003) for i in range(int(length * RATE))]


def sparkle(b, start, end, count, volume):
    for _ in range(count):
        add(b, random.uniform(start, end), ping(random.choice([N['E6'], N['G6'], 2093.0, 2637.0, 3136.0, 3951.0]), random.uniform(0.12, 0.25), volume * random.uniform(0.4, 1.0)))


def shimmer(b, delay=0.11, feedback=0.28, taps=3):
    """A soft echo so the bells ring in a small room instead of sounding dry."""
    d = int(delay * RATE)
    out = list(b)
    for k in range(1, taps + 1):
        g = feedback ** k
        off = d * k
        for i in range(off, len(b)):
            out[i] += b[i - off] * g
    return out


def fade_out(b, seconds=0.06):
    n = int(seconds * RATE)
    for i in range(n):
        b[len(b) - 1 - i] *= i / n
    return b


def normalise(b, peak=0.8):
    m = max(abs(v) for v in b) or 1.0
    return [v * peak / m for v in b]


def save(name, samples, peak=0.8):
    samples = fade_out(normalise(samples, peak))
    path = os.path.join(OUT, name + '.wav')
    with wave.open(path, 'wb') as w:
        w.setnchannels(1)
        w.setsampwidth(2)
        w.setframerate(RATE)
        w.writeframes(b''.join(struct.pack('<h', int(max(-1.0, min(1.0, v)) * 32767)) for v in samples))
    print(f'{name}.wav  {len(samples) / RATE:.2f}s  {os.path.getsize(path) // 1024} KB')


os.makedirs(OUT, exist_ok=True)

# correct: one bright, soft-edged ping (the instant "yes")
b = buf(0.5)
add(b, 0, bell(N['G5'], 0.45, 1.0))
add(b, 0, bell(N['G6'], 0.3, 0.25))
save('correct', shimmer(b, 0.09, 0.22, 2), 0.7)

# step: soft bright bell, three rising notes, a gentle sparkle (about 1.5 s)
b = buf(1.5)
add(b, 0.00, bell(N['C5'], 0.55, 0.7))
for t, note in ((0.20, 'E5'), (0.38, 'G5'), (0.56, 'C6')):
    add(b, t, bell(N[note], 0.7, 0.9))
sparkle(b, 0.78, 1.2, 9, 0.22)
save('step', shimmer(b, 0.11, 0.3, 3))

# level: the big one: a rising bell run, a held shining chord, and a longer shower of sparkles (about 3 s)
b = buf(3.2)
for t, note in ((0.00, 'C5'), (0.13, 'E5'), (0.26, 'G5'), (0.39, 'C6'), (0.52, 'E6')):
    add(b, t, bell(N[note], 0.8, 0.85))
for note in ('C6', 'E6', 'G6'):
    add(b, 0.72, bell(N[note], 1.9, 0.6))
add(b, 0.72, bell(N['C5'], 2.0, 0.5))
sparkle(b, 0.85, 2.9, 26, 0.2)
save('level', shimmer(b, 0.13, 0.32, 4))

# retry: a soft, kind two-note nudge that rises at the end (encouraging, never a buzzer)
b = buf(0.7)
add(b, 0.00, pluck(N['A4'], 0.3, 0.8))
add(b, 0.17, pluck(N['C5'], 0.45, 0.7))
save('retry', shimmer(b, 0.1, 0.18, 2), 0.45)  # quieter on purpose: a nudge, not a bang
