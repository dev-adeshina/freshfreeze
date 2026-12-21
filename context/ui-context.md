# FRESH FREEZE — Visual Design Tokens

## 1. Visual Identity

| Property | Design Decision |
|---|---|
| Design Direction | Modern, minimal, premium food-commerce experience |
| Primary Visual Style | Clean, bright, soft and spacious |
| Primary Background | Foggy White |
| Primary Brand Color | Cobalt Blue |
| Secondary Brand Color | Ice Blue |
| Accent Color | Electric Blue |
| Supporting Color | Cyan |
| Typography Style | Modern geometric sans-serif |
| Component Style | Rounded cards, soft borders, subtle shadows |
| Image Style | High-quality, realistic food photography |
| Overall Impression | Freshness, trust, quality and convenience |

## 2. Complete Color Palette

### 2.1 Brand Colors

| Token | Hex Value | Usage |
|---|---|---|
| `--color-brand-50` | `#F0F7FF` | Extremely light brand background |
| `--color-brand-100` | `#E1EFFF` | Selected backgrounds and subtle highlights |
| `--color-brand-200` | `#BFDBFE` | Soft borders and decorative elements |
| `--color-brand-300` | `#8EC5FF` | Disabled illustrations and soft accents |
| `--color-brand-400` | `#55A5F5` | Secondary brand elements |
| `--color-brand-500` | `#2687EF` | Interactive highlights |
| `--color-brand-600` | `#1475E8` | Primary buttons and links |
| `--color-brand-700` | `#0D5FC7` | Hover and active states |
| `--color-brand-800` | `#104DA0` | Strong emphasis |
| `--color-brand-900` | `#123D78` | Dark brand surfaces |
| `--color-brand-950` | `#0B264B` | Deep navy backgrounds |

### 2.2 Background and Surface Colors

| Token | Hex Value | Usage |
|---|---|---|
| `--color-background` | `#F4F7FB` | Main application background |
| `--color-background-soft` | `#EFF4FA` | Secondary page backgrounds |
| `--color-background-muted` | `#EAF0F7` | Muted sections and placeholders |
| `--color-surface` | `#FFFFFF` | Cards, modals and content containers |
| `--color-surface-elevated` | `#FFFFFF` | Dropdowns, popovers and floating panels |
| `--color-surface-soft` | `#F8FAFD` | Subtle card backgrounds |
| `--color-surface-blue` | `#EAF4FF` | Selected cards and informational panels |
| `--color-surface-cold` | `#EAF9FF` | Cold-chain and frozen-product highlights |

### 2.3 Text Colors

| Token | Hex Value | Usage |
|---|---|---|
| `--color-text-primary` | `#172B4D` | Headings and primary content |
| `--color-text-secondary` | `#52647A` | Supporting text |
| `--color-text-muted` | `#8291A5` | Captions and secondary labels |
| `--color-text-disabled` | `#B0BBC9` | Disabled text |
| `--color-text-inverse` | `#FFFFFF` | Text on dark backgrounds |
| `--color-text-brand` | `#1269D3` | Links and branded text |
| `--color-text-price` | `#075FC6` | Product prices and important amounts |

### 2.4 Border Colors

| Token | Hex Value | Usage |
|---|---|---|
| `--color-border` | `#E3EAF2` | Default card and input borders |
| `--color-border-light` | `#EEF2F7` | Subtle dividers |
| `--color-border-strong` | `#CBD7E5` | Stronger visual separation |
| `--color-border-brand` | `#9BC8FA` | Selected and focused elements |
| `--color-border-focus` | `#2687EF` | Keyboard focus indicators |

### 2.5 Semantic Colors

| Token | Hex Value | Background Variant | Usage |
|---|---|---|---|
| `--color-success` | `#159768` | `#E9F8F0` | Successful payments, delivered orders and available stock |
| `--color-warning` | `#D99319` | `#FFF6E5` | Low stock and pending operations |
| `--color-danger` | `#DC4545` | `#FFF0F0` | Failed payments, cancellations and errors |
| `--color-info` | `#1875D1` | `#EAF4FF` | General notifications and order information |
| `--color-processing` | `#2687EF` | `#EAF4FF` | Processing and active order states |
| `--color-neutral` | `#77869A` | `#F0F3F7` | Inactive and unclassified states |

### 2.6 Cold-Chain and Freshness Accent Colors

| Token | Hex Value | Usage |
|---|---|---|
| `--color-ice-50` | `#F0FBFF` | Frozen product backgrounds |
| `--color-ice-100` | `#DDF5FF` | Cold-chain badges |
| `--color-ice-300` | `#7ED8F5` | Decorative ice elements |
| `--color-ice-500` | `#20B9E8` | Cold-chain icons and indicators |
| `--color-ice-700` | `#087FAE` | Strong cold-chain emphasis |
| `--color-freshness` | `#159768` | Verified freshness information |
| `--color-quality` | `#1475E8` | Quality assurance indicators |

Note: Frozen condition and freshness must remain separate product attributes. Do not automatically interpret a frozen product as fresh or stale. Only display freshness-related labels when supported by actual inventory information.

### 2.7 Promotional and Offer Colors

| Token | Hex Value | Usage |
|---|---|---|
| `--color-promo` | `#F2A900` | Discount indicators |
| `--color-promo-soft` | `#FFF5D9` | Promotional badges |
| `--color-price-original` | `#8995A5` | Original prices |
| `--color-price-discount` | `#D94B44` | Discounted prices where emphasis is needed |
| `--color-rating` | `#F5B82E` | Product ratings and star icons |

## 3. Typography System

### 3.1 Font Families

| Token | Font Family | Usage |
|---|---|---|
| `--font-primary` | Inter | Application interface, buttons, forms and body text |
| `--font-heading` | Manrope | Landing page headings and prominent promotional headlines |
| `--font-fallback` | Arial, sans-serif | System fallback |

Use Inter as the primary application font. Use Manrope selectively for marketing headlines and prominent landing-page sections.

### 3.2 Font Weights

| Token | Weight | Usage |
|---|---:|---|
| `--font-weight-regular` | 400 | Body text and descriptions |
| `--font-weight-medium` | 500 | Navigation, labels and secondary headings |
| `--font-weight-semibold` | 600 | Buttons, product names and card headings |
| `--font-weight-bold` | 700 | Section headings and prices |
| `--font-weight-extrabold` | 800 | Hero headlines and promotional emphasis |

### 3.3 Font Sizes

| Token | Size | Usage |
|---|---:|---|
| `--text-xs` | 11px | Micro labels and metadata |
| `--text-sm` | 12px | Product badges and captions |
| `--text-base-sm` | 13px | Compact interface descriptions |
| `--text-base` | 14px | Standard application text |
| `--text-md` | 16px | Product descriptions and body text |
| `--text-lg` | 18px | Card titles and important labels |
| `--text-xl` | 20px | Subsection headings |
| `--text-2xl` | 24px | Section headings |
| `--text-3xl` | 30px | Page headings |
| `--text-4xl` | 36px | Marketing headings |
| `--text-5xl` | 48px | Landing page hero headlines |
| `--text-6xl` | 60px | Large desktop hero headlines |

### 3.4 Line Heights

| Token | Value | Usage |
|---|---:|---|
| `--leading-tight` | 1.15 | Large headings |
| `--leading-snug` | 1.3 | Section headings |
| `--leading-normal` | 1.5 | Body text |
| `--leading-relaxed` | 1.65 | Longer descriptions |
| `--leading-loose` | 1.8 | Editorial and informational content |

### 3.5 Typography Rules

| Rule | Requirement |
|---|---|
| Application Font | Use Inter consistently throughout the shopping experience |
| Landing Headlines | Use Manrope with bold or extrabold weights |
| Product Prices | Use semibold or bold weights |
| Product Names | Use medium or semibold weights |
| Descriptions | Use regular weight |
| Buttons | Use semibold weight |
| Small Labels | Use medium weight |
| Mobile Headlines | Reduce heading sizes to prevent unnecessary wrapping |
| Currency | Display Nigerian Naira using the ₦ symbol |
| Product Weight | Display measurement units consistently using kg and g |

## 4. Border Radius Scale

| Token | Value | Usage |
|---|---:|---|
| `--radius-none` | 0px | Elements requiring square edges |
| `--radius-xs` | 4px | Small labels and compact indicators |
| `--radius-sm` | 8px | Small buttons and input elements |
| `--radius-md` | 12px | Standard buttons and compact cards |
| `--radius-lg` | 16px | Product cards and form containers |
| `--radius-xl` | 20px | Large cards and content panels |
| `--radius-2xl` | 24px | Promotional cards and modals |
| `--radius-3xl` | 32px | Large hero sections and decorative containers |
| `--radius-full` | 9999px | Pills, badges, avatars and circular buttons |

## 5. Shadows and Elevation

| Token | Value | Usage |
|---|---|---|
| `--shadow-none` | `none` | Flat elements |
| `--shadow-xs` | `0 1px 2px rgba(15, 35, 65, 0.04)` | Subtle separation |
| `--shadow-sm` | `0 2px 6px rgba(15, 35, 65, 0.05)` | Product cards |
| `--shadow-md` | `0 4px 12px rgba(15, 35, 65, 0.08)` | Elevated cards |
| `--shadow-lg` | `0 8px 24px rgba(15, 35, 65, 0.10)` | Dropdowns and modals |
| `--shadow-xl` | `0 16px 40px rgba(15, 35, 65, 0.12)` | Floating panels and prominent overlays |
| `--shadow-brand` | `0 6px 18px rgba(20, 117, 232, 0.22)` | Primary CTA buttons |

## 6. Accent Variants

### 6.1 Brand Gradient Variants

| Token | Value | Usage |
|---|---|---|
| `--gradient-brand` | `linear-gradient(135deg, #0D5FC7 0%, #2687EF 100%)` | Primary promotional sections |
| `--gradient-cold` | `linear-gradient(135deg, #1475E8 0%, #20B9E8 100%)` | Cold-chain and freshness visuals |
| `--gradient-dark` | `linear-gradient(135deg, #0B264B 0%, #104DA0 100%)` | Premium promotional banners |
| `--gradient-soft` | `linear-gradient(135deg, #F0F7FF 0%, #E1F3FF 100%)` | Subtle decorative backgrounds |

### 6.2 Contextual Accent Usage

| Context | Accent | Visual Treatment |
|---|---|---|
| Primary CTA | Cobalt Blue | Solid blue button with white text |
| Secondary CTA | White | White button with blue border/text |
| Product Availability | Green | Small availability indicator |
| Frozen Products | Ice Blue | Snowflake icon and blue-tinted badge |
| Freshness Information | Green | Verified freshness indicator |
| Delivery Tracking | Cobalt Blue | Route lines, location markers and progress states |
| Payment Success | Green | Success icon and confirmation badge |
| Promotions | Gold/Amber | Discount badges and savings labels |
| Order Processing | Blue | Active progress indicator |
| Errors | Red | Error messages and validation states |

### 6.3 AI Accent Variant

| Token | Hex Value | Usage |
|---|---|---|
| `--color-ai` | Not defined | No dedicated AI functionality in the initial MVP |
| `--color-ai-surface` | Not defined | Reserved for future AI interfaces |

Do not introduce purple AI gradients or AI-specific visual treatments without an approved AI feature. Reuse the existing brand palette for ordinary intelligent search, recommendations or automation interfaces.

## 7. Responsive Design Principles

| Property | Mobile | Tablet | Desktop |
|---|---|---|---|
| Content Width | Full available width | Fluid with margins | Constrained maximum width |
| Page Padding | 12–16px | 24px | 32–48px |
| Card Radius | 12–16px | 16–20px | 16–24px |
| Grid | 2 columns for product listings | 3 columns | 3–4 columns |
| Hero Headline | 28–36px | 40–48px | 48–60px |
| Navigation | Bottom navigation where appropriate | Responsive navigation | Horizontal navigation |
| Product Images | Consistent aspect ratio | Consistent aspect ratio | Consistent aspect ratio |
| Buttons | Full-width where appropriate | Context-dependent | Content-width or full-width |

## 8. Component Styling Principles

| Component | Styling Requirement |
|---|---|
| Primary Button | Cobalt background, white text, 12px radius |
| Secondary Button | White background, cobalt text, subtle border |
| Product Card | White surface, 16px radius, subtle shadow |
| Search Input | Foggy white or white surface, rounded corners |
| Category Icon | Blue-tinted circular or rounded container |
| Status Badge | Semantic background, matching text and icon |
| Product Image | High-quality photography, rounded corners |
| Navigation Bar | White or foggy white background |
| Bottom Navigation | White surface, active cobalt icon |
| Price Label | Strong brand blue, semibold/bold |
| Modal | White surface, 24px radius, elevated shadow |
| Promotional Banner | Deep cobalt or brand gradient |
| Checkout Summary | White surface with clear price hierarchy |

## 9. Overall UI Consistency Rules

| Rule | Requirement |
|---|---|
| Background Consistency | Use foggy white as the primary application canvas |
| Brand Consistency | Use cobalt blue for primary interactions |
| Surface Consistency | Use white for cards and elevated containers |
| Contrast | Maintain readable contrast between text and background |
| Borders | Prefer subtle cool-gray borders over heavy outlines |
| Shadows | Use soft shadows sparingly |
| Images | Prioritize realistic, high-quality protein photography |
| Spacing | Use consistent spacing across related components |
| Radius | Use the defined radius scale instead of arbitrary values |
| Status Colors | Use semantic colors consistently |
| Mobile First | Prioritize mobile shopping usability |
| Desktop Adaptation | Expand and reorganize layouts rather than simply stretching mobile components |