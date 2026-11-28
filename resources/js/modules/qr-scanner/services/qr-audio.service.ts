export class QrAudioService {
    private ctx: AudioContext | null = null;
    public enabled = true;
    public volume = 0.35;

    /**
     * Unlock AudioContext after an explicit user interaction (tap/click).
     */
    unlock(): void {
        if (typeof window === 'undefined') return;
        try {
            if (!this.ctx) {
                const AudioCtx =
                    window.AudioContext || (window as any).webkitAudioContext;
                if (AudioCtx) {
                    this.ctx = new AudioCtx();
                }
            }
            if (this.ctx && this.ctx.state === 'suspended') {
                void this.ctx.resume();
            }
        } catch {
            // Audio unavailable — never block scanner
        }
    }

    /** Short neutral tick when a QR code is detected */
    playDetected(): void {
        this.playTone(920, 0.05, 'sine', 0.15);
    }

    /** Bright ascending two-tone chime for successful ENTRY */
    playEntrySuccess(): void {
        this.playSequence([
            { freq: 587.33, duration: 0.09, delay: 0, type: 'sine' },
            { freq: 880.0, duration: 0.14, delay: 0.09, type: 'sine' },
        ]);
    }

    /** Distinct calm descending-resolve chime for successful EXIT */
    playExitSuccess(): void {
        this.playSequence([
            { freq: 783.99, duration: 0.09, delay: 0, type: 'triangle' },
            { freq: 659.25, duration: 0.14, delay: 0.09, type: 'triangle' },
        ]);
    }

    /** Neutral single tone for idempotent duplicate */
    playDuplicate(): void {
        this.playTone(466.16, 0.18, 'triangle', 0.25);
    }

    /** Low double-beep for business rejection or invalid QR */
    playError(): void {
        this.playSequence([
            { freq: 240, duration: 0.11, delay: 0, type: 'sawtooth' },
            { freq: 190, duration: 0.16, delay: 0.13, type: 'sawtooth' },
        ]);
    }

    /** Distinct pulse for network / connectivity failure */
    playNetworkError(): void {
        this.playSequence([
            { freq: 310, duration: 0.08, delay: 0, type: 'square' },
            { freq: 220, duration: 0.08, delay: 0.1, type: 'square' },
            { freq: 165, duration: 0.14, delay: 0.2, type: 'square' },
        ]);
    }

    private playTone(
        freq: number,
        duration: number,
        type: OscillatorType,
        gainScale = 1,
    ): void {
        if (!this.enabled || typeof window === 'undefined') return;
        try {
            this.unlock();
            if (!this.ctx) return;

            const now = this.ctx.currentTime;
            const osc = this.ctx.createOscillator();
            const gain = this.ctx.createGain();

            osc.type = type;
            osc.frequency.setValueAtTime(freq, now);

            const peak = Math.max(0.01, Math.min(1, this.volume * gainScale));
            gain.gain.setValueAtTime(peak, now);
            gain.gain.exponentialRampToValueAtTime(0.001, now + duration);

            osc.connect(gain);
            gain.connect(this.ctx.destination);

            osc.start(now);
            osc.stop(now + duration);
        } catch {
            // Audio error must never interrupt scanning
        }
    }

    private playSequence(
        notes: Array<{
            freq: number;
            duration: number;
            delay: number;
            type: OscillatorType;
        }>,
    ): void {
        if (!this.enabled || typeof window === 'undefined') return;
        try {
            this.unlock();
            if (!this.ctx) return;

            const base = this.ctx.currentTime;
            const peak = Math.max(0.01, Math.min(1, this.volume));

            for (const note of notes) {
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();

                osc.type = note.type;
                osc.frequency.setValueAtTime(note.freq, base + note.delay);

                gain.gain.setValueAtTime(peak, base + note.delay);
                gain.gain.exponentialRampToValueAtTime(
                    0.001,
                    base + note.delay + note.duration,
                );

                osc.connect(gain);
                gain.connect(this.ctx.destination);

                osc.start(base + note.delay);
                osc.stop(base + note.delay + note.duration);
            }
        } catch {
            // Audio error must never interrupt scanning
        }
    }
}
