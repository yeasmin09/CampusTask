<?php
/**
 * CampusTask — 3D Hero Art Component (Inline SVG + Floating Glass Cards)
 * 
 * Midnight Navy + Champagne Gold 3D Composition
 * Features:
 * - Deep Indigo & Glow Radial Gradient Sphere with breathe animation
 * - 2 Organic Blobs with Champagne->Gold->Bronze gradient, dot-pattern & indigo outline
 * - Wavy 3D Tube stroke with specular highlight line
 * - Glossy spheres (Gold, Rose-Gold, Platinum, Indigo, Emerald) & Platinum Ring
 * - 2 Floating Glass Cards with mouse parallax depths & floating keyframes
 */
?>
<div class="ct-hero-art hero-composition" style="position: relative; width: 100%; max-width: 540px; margin: 0 auto; aspect-ratio: 1 / 1;">
    <!-- Main Dimensional SVG Graphic -->
    <svg viewBox="0 0 540 540" fill="none" xmlns="http://www.w3.org/2000/svg" style="width: 100%; height: 100%; overflow: visible;">
        <defs>
            <!-- Dot Pattern Texture for Organic Blobs -->
            <pattern id="ctBlobDots" x="0" y="0" width="16" height="16" patternUnits="userSpaceOnUse">
                <circle cx="8" cy="8" r="1.5" fill="rgba(142, 100, 32, 0.35)" />
            </pattern>

            <!-- Radial Gradient for Main Deep Sphere -->
            <radialGradient id="sphereGrad" cx="35%" cy="30%" r="70%">
                <stop offset="0%" stop-color="#6A6FD6" />
                <stop offset="45%" stop-color="#232A73" />
                <stop offset="100%" stop-color="#0A0D2E" />
            </radialGradient>

            <!-- Organic Gold Gradient for Blobs -->
            <linearGradient id="blobGrad" x1="15%" y1="10%" x2="85%" y2="90%">
                <stop offset="0%" stop-color="#F6E3B0" />
                <stop offset="55%" stop-color="#D4A94F" />
                <stop offset="100%" stop-color="#8E6420" />
            </linearGradient>

            <!-- Small Glossy Spheres Gradients -->
            <radialGradient id="goldSphereGrad" cx="35%" cy="30%" r="65%">
                <stop offset="0%" stop-color="#FFF5D6" />
                <stop offset="50%" stop-color="#E6C27A" />
                <stop offset="100%" stop-color="#8E6420" />
            </radialGradient>

            <radialGradient id="roseSphereGrad" cx="35%" cy="30%" r="65%">
                <stop offset="0%" stop-color="#FDE8E3" />
                <stop offset="50%" stop-color="#C98B7A" />
                <stop offset="100%" stop-color="#6E3526" />
            </radialGradient>

            <radialGradient id="platSphereGrad" cx="35%" cy="30%" r="65%">
                <stop offset="0%" stop-color="#FFFFFF" />
                <stop offset="50%" stop-color="#D8DEE9" />
                <stop offset="100%" stop-color="#818EA3" />
            </radialGradient>

            <radialGradient id="indigoSphereGrad" cx="35%" cy="30%" r="65%">
                <stop offset="0%" stop-color="#7B83EB" />
                <stop offset="50%" stop-color="#232A73" />
                <stop offset="100%" stop-color="#0E1238" />
            </radialGradient>

            <radialGradient id="emeraldSphereGrad" cx="35%" cy="30%" r="65%">
                <stop offset="0%" stop-color="#86EFAC" />
                <stop offset="50%" stop-color="#10B981" />
                <stop offset="100%" stop-color="#064E3B" />
            </radialGradient>

            <!-- Filter Drop Shadows -->
            <filter id="sphereShadow" x="-20%" y="-20%" width="140%" height="140%">
                <feDropShadow dx="0" dy="24" stdDeviation="28" flood-color="#05081A" flood-opacity="0.8" />
            </filter>
            
            <filter id="softGlow" x="-30%" y="-30%" width="160%" height="160%">
                <feGaussianBlur stdDeviation="35" result="blur" />
            </filter>
        </defs>

        <!-- Background Ambient Glow Behind Sphere -->
        <circle cx="270" cy="270" r="170" fill="#262F78" opacity="0.65" filter="url(#softGlow)" />

        <!-- Layer 1: Platinum Ring (Back) -->
        <g data-parallax-depth="8" class="float-4">
            <ellipse cx="180" cy="170" rx="42" ry="24" transform="rotate(-28 180 170)" stroke="url(#platSphereGrad)" stroke-width="7" fill="none" opacity="0.9" />
        </g>

        <!-- Layer 2: Large Breathing Central Sphere -->
        <g data-parallax-depth="12" class="breathe">
            <circle cx="270" cy="270" r="145" fill="url(#sphereGrad)" filter="url(#sphereShadow)" />
        </g>

        <!-- Layer 3: Two Organic Gold Blobs with Texture & Indigo Outline -->
        <g data-parallax-depth="22" class="float-1">
            <!-- Upper Right Gold Blob -->
            <path d="M 280,185 C 340,165 410,210 395,255 C 380,300 325,295 285,275 C 245,255 220,205 280,185 Z"
                  fill="url(#blobGrad)" stroke="#161C4C" stroke-width="8" stroke-linejoin="round" />
            <path d="M 280,185 C 340,165 410,210 395,255 C 380,300 325,295 285,275 C 245,255 220,205 280,185 Z"
                  fill="url(#ctBlobDots)" />
        </g>

        <g data-parallax-depth="18" class="float-2">
            <!-- Lower Left Gold Blob -->
            <path d="M 220,330 C 270,320 330,350 315,385 C 300,420 230,425 190,400 C 150,375 170,340 220,330 Z"
                  fill="url(#blobGrad)" stroke="#161C4C" stroke-width="7" stroke-linejoin="round" />
            <path d="M 220,330 C 270,320 330,350 315,385 C 300,420 230,425 190,400 C 150,375 170,340 220,330 Z"
                  fill="url(#ctBlobDots)" />
        </g>

        <!-- Layer 4: Wavy Tube Stroke in Indigo with Specular Highlight -->
        <g data-parallax-depth="26" class="float-3">
            <!-- Outer Indigo Tube -->
            <path d="M 175,255 C 215,220 255,305 325,250 C 375,210 405,260 435,245"
                  fill="none" stroke="#232A73" stroke-width="22" stroke-linecap="round" />
            <!-- Specular Top Highlight -->
            <path d="M 175,253 C 215,218 255,303 325,248 C 375,208 405,258 435,243"
                  fill="none" stroke="rgba(255, 255, 255, 0.65)" stroke-width="3" stroke-linecap="round" />
        </g>

        <!-- Layer 5: Floating Glossy Spheres -->
        <!-- Emerald Tinted Sphere (Top Left) -->
        <g data-parallax-depth="32" class="float-5">
            <circle cx="140" cy="160" r="16" fill="url(#emeraldSphereGrad)" filter="url(#sphereShadow)" />
        </g>

        <!-- Platinum Sphere (Upper Right) -->
        <g data-parallax-depth="30" class="float-4">
            <circle cx="435" cy="155" r="26" fill="url(#platSphereGrad)" filter="url(#sphereShadow)" />
        </g>

        <!-- Warm Gold Sphere (Mid Right) -->
        <g data-parallax-depth="38" class="float-1">
            <circle cx="450" cy="275" r="20" fill="url(#goldSphereGrad)" filter="url(#sphereShadow)" />
        </g>

        <!-- Rose Gold Sphere (Bottom Center) -->
        <g data-parallax-depth="28" class="float-2">
            <circle cx="365" cy="425" r="22" fill="url(#roseSphereGrad)" filter="url(#sphereShadow)" />
        </g>

        <!-- Deep Indigo Glossy Sphere (Left) -->
        <g data-parallax-depth="20" class="float-3">
            <circle cx="125" cy="295" r="18" fill="url(#indigoSphereGrad)" filter="url(#sphereShadow)" />
        </g>
    </svg>

    <!-- Floating Glass Card 1: New Task -->
    <div class="ct-glass-card float-3" data-parallax-depth="35"
         style="position: absolute; bottom: 80px; left: -20px; z-index: 10; max-width: 250px; padding: 14px 18px; box-shadow: 0 16px 36px rgba(0,0,0,0.55);">
        <div style="font-size: 10px; font-weight: 700; color: var(--gold); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 4px;">
            ⚡ NEW TASK
        </div>
        <div style="font-size: 13px; font-weight: 700; color: var(--white); margin-bottom: 4px; line-height: 1.3;">
            Design a Presentation
        </div>
        <div style="font-size: 11px; color: var(--muted); font-weight: 500;">
            BDT 800 &bull; 10 applicants
        </div>
    </div>

    <!-- Floating Glass Card 2: Rating & Accepted -->
    <div class="ct-glass-card float-5" data-parallax-depth="45"
         style="position: absolute; top: 60px; right: -15px; z-index: 10; padding: 12px 18px; box-shadow: 0 16px 36px rgba(0,0,0,0.55);">
        <div style="display: flex; align-items: center; gap: 8px;">
            <div style="width: 24px; height: 24px; border-radius: 50%; background: #10B981; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: bold;">
                ✓
            </div>
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--white); line-height: 1.2;">
                    Accepted
                </div>
                <div style="font-size: 11px; color: var(--gold); font-weight: 600;">
                    ★ 5.0 Rating
                </div>
            </div>
        </div>
    </div>
</div>
