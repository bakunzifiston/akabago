# Game sounds

Original sound effects for the demo game on the home page. They are generated from sine waves by `scripts/make-game-sounds.py`:
no recordings, no voices, nothing taken from any game or sound library, so there is nothing to license. Re-run the script to rebuild them.

| File | Plays when | Length |
|---|---|---|
| `correct.wav` | the child taps the right answer (a bright ping) | 0.5 s |
| `step.wav` | Kanyana takes a step (soft bell, three rising notes, a little sparkle) | 1.5 s |
| `level.wav` | the last step is done (a bigger celebration) | 3.2 s |
| `retry.wav` | a wrong answer (a soft, kind nudge, never a buzzer) | 0.7 s |

Only one sound plays at a time, so quick taps never pile up. A mute button sits on the game. You may replace any file with your own
(`.wav`, `.mp3` or `.ogg`, same name) if you have the right to use it; keep each under about 100 KB and never use real children's voices.
