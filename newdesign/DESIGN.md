---
name: Forest Whisper
colors:
  surface: '#fbf9f5'
  surface-dim: '#dbdad6'
  surface-bright: '#fbf9f5'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#f5f3ef'
  surface-container: '#efeeea'
  surface-container-high: '#eae8e4'
  surface-container-highest: '#e4e2de'
  on-surface: '#1b1c1a'
  on-surface-variant: '#444840'
  inverse-surface: '#30312e'
  inverse-on-surface: '#f2f0ed'
  outline: '#74786f'
  outline-variant: '#c4c8bd'
  surface-tint: '#516447'
  primary: '#516447'
  on-primary: '#ffffff'
  primary-container: '#8fa382'
  on-primary-container: '#283920'
  inverse-primary: '#b8cdaa'
  secondary: '#79564b'
  on-secondary: '#ffffff'
  secondary-container: '#ffd0c2'
  on-secondary-container: '#7a574c'
  tertiary: '#6a5d43'
  on-tertiary: '#ffffff'
  tertiary-container: '#ac9b7e'
  on-tertiary-container: '#3e331d'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#d4e9c4'
  primary-fixed-dim: '#b8cdaa'
  on-primary-fixed: '#101f09'
  on-primary-fixed-variant: '#3a4c31'
  secondary-fixed: '#ffdbd0'
  secondary-fixed-dim: '#eabcaf'
  on-secondary-fixed: '#2d150d'
  on-secondary-fixed-variant: '#5f3f35'
  tertiary-fixed: '#f4e0c0'
  tertiary-fixed-dim: '#d7c4a5'
  on-tertiary-fixed: '#241a06'
  on-tertiary-fixed-variant: '#52452d'
  background: '#fbf9f5'
  on-background: '#1b1c1a'
  surface-variant: '#e4e2de'
typography:
  headline-xl:
    fontFamily: Peyda
    fontSize: 42px
    fontWeight: '700'
    lineHeight: '1.2'
    letterSpacing: -0.02em
  headline-lg:
    fontFamily: Peyda
    fontSize: 32px
    fontWeight: '600'
    lineHeight: '1.3'
  headline-md:
    fontFamily: Peyda
    fontSize: 24px
    fontWeight: '600'
    lineHeight: '1.4'
  body-lg:
    fontFamily: Vazirmatn
    fontSize: 18px
    fontWeight: '400'
    lineHeight: '1.8'
  body-md:
    fontFamily: Vazirmatn
    fontSize: 16px
    fontWeight: '400'
    lineHeight: '1.6'
  label-md:
    fontFamily: Estedad
    fontSize: 14px
    fontWeight: '500'
    lineHeight: '1.5'
  headline-lg-mobile:
    fontFamily: Peyda
    fontSize: 28px
    fontWeight: '600'
    lineHeight: '1.3'
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  unit: 4px
  gutter: 24px
  margin-mobile: 16px
  margin-desktop: 64px
  container-max: 1200px
---

## Brand & Style

This design system embodies a **Minimalist, Cozy, and Kawaii** aesthetic tailored for a premium Japanese-inspired stationery experience. The brand personality is gentle, artisanal, and deeply rooted in the tranquility of Japanese nature. It aims to evoke a sense of nostalgic warmth and high-quality craftsmanship.

The visual style blends **Modern Minimalism** with **Tactile / Skeuomorphic** accents. Key characteristics include:
- **Hand-drawn Feel:** Incorporating organic, imperfect lines and watercolor textures to suggest human touch and artistic intent.
- **Natural Serenity:** Utilizing a soft, earthy color palette and nature-inspired motifs (leaves, acorns, blossoms).
- **Premium Comfort:** Balancing "Kawaii" playfulness with sophisticated white space and elegant typography to maintain a high-end stationery boutique feel.

## Colors

The palette is derived from natural elements—moss, cherry blossoms, and aged paper. It avoids all high-saturation or neon tones to maintain a calm, premium atmosphere.

- **Primary (Herbal Green):** Used for main actions, active states, and primary brand iconography.
- **Secondary (Cherry Blossom Pink):** Reserved for delicate accents, "New" badges, or soft highlights.
- **Tertiary (Warm Beige):** Used for surface containers, secondary buttons, and paper-like backgrounds.
- **Neutral (Warm White):** The primary background color, providing a clean, airy canvas.
- **Text & Stroke:** A soft, desaturated dark brown (#4A4238) is used instead of pure black to maintain the "cozy" hand-drawn vibe.

## Typography

The typography is optimized for Persian (RTL) legibility with a focus on friendly, rounded letterforms. 

- **Headlines:** Uses **Peyda** for its soft, modern curves. Large headings should feel approachable and slightly "bubbly" but professional.
- **Body:** **Vazirmatn** provides a clean, neutral reading experience for product descriptions and blog content, utilizing generous line heights (1.6 - 1.8) to enhance the minimalist feel.
- **Labels/UI:** **Estedad** is used for functional UI elements like buttons and navigation for its clarity at smaller scales.

All type is rendered in a deep, warm charcoal/brown rather than black to soften the visual impact.

## Layout & Spacing

The layout follows a **Fluid Grid** model with a maximum container width to maintain an editorial, premium feel on large screens.

- **RTL-First:** All layouts are designed from right-to-left. 
- **Grid:** A 12-column grid is used for desktop (64px margins), collapsing to a 4-column grid for mobile (16px margins).
- **Rhythm:** An 8px base unit drives all padding and margins. Whitespace is used aggressively to separate product categories and create a "breathable" shopping experience.
- **Organic Breaks:** Instead of rigid horizontal lines, use "hand-drawn" dividers (subtle wavy lines) to separate sections, reinforcing the stationery theme.

## Elevation & Depth

To maintain the "hand-drawn" and "cozy" feel, depth is created through **Tonal Layers** and **Subtle Ambient Shadows** rather than stark physical metaphors.

- **Surface Layers:** The base is `Neutral (Warm White)`. Secondary containers use `Tertiary (Warm Beige)` or `Light Olive` with watercolor textures applied as background images.
- **Shadows:** Use very soft, diffused shadows with a slight color tint (e.g., a drop shadow with 5% opacity of the Primary Green) to make cards feel like they are resting gently on paper.
- **Paper Grain:** Apply a subtle noise/grain overlay across the entire UI to simulate the texture of high-quality washi paper.

## Shapes

The shape language is organic and "squishy." 

- **Corner Radius:** Standard components use a **0.5rem (8px)** radius. Larger cards and featured sections use **1rem (16px)** to emphasize the friendly aesthetic.
- **Organic Blobs:** Background decorative elements should use irregular, non-geometric "blob" shapes with watercolor fills.
- **Borders:** When borders are needed, use a slightly "shaky" or variable-width stroke to mimic a hand-drawn ink line.

## Components

### Buttons
- **Primary:** Rounded corners (8px), solid Herbal Green fill, white text. Hover state involves a subtle "lift" effect and a slight shift to a warmer green.
- **Secondary:** Outlined with a hand-drawn style stroke, or a soft Beige fill.

### Cards (Product)
- Minimalist design: Product image on a clean background, followed by Peyda-weighted titles.
- On hover, a soft watercolor-textured border appears around the card.

### Inputs & Forms
- Input fields use a light cream background with a soft brown border. 
- Focus states are indicated by a gentle "glow" in the Primary Green color.

### Iconography
- Custom-drawn icons representing nature (leaves, acorns, pinecones) and stationery (fountain pens, washi tape rolls, ink bottles).
- Icons should have a "sketchy" look with open paths and slightly uneven lines.

### Special Components
- **Watercolor Badges:** Circular or organic-shaped badges for "Sale" or "Exclusive" items using a soft Cherry Blossom Pink wash.
- **Hand-drawn Dividers:** SVG-based wavy or dashed lines to replace standard horizontal rules.