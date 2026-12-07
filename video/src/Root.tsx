import React from 'react';
import {Composition} from 'remotion';
import {Tutorial} from './Tutorial';
import {FPS, PLAN} from './plan';

export const Root: React.FC = () => (
    <Composition id="Tutorial" component={Tutorial} durationInFrames={PLAN.total} fps={FPS} width={1920} height={1080} />
);
