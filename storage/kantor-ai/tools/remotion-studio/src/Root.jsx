import React from 'react';
import { Composition } from 'remotion';
import { MotionComposition } from './MotionComposition.jsx';

export const RemotionRoot = () => {
    return (
        <Composition
            id="KantorMotion9x16"
            component={MotionComposition}
            durationInFrames={450}
            fps={30}
            width={1080}
            height={1920}
            calculateMetadata={({ props }) => {
                const dur = Math.max(5, Math.min(240, Number(props?.duration_seconds || 15)));
                return {
                    durationInFrames: Math.round(dur * 30),
                };
            }}
            defaultProps={{
                product_title: 'Studio Animasi Kantor AI',
                hook_badge: 'REMOTION STUDIO 9:16',
                cta_text: 'Simpan & Bagikan!',
                duration_seconds: 15,
                scenes: [],
                subtitle_chunks: [],
            }}
        />
    );
};
