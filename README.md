# DSI Hero Video (Settings) — v1.1.0

**Fail-safe version** that avoids Customizer entirely. It adds a settings page at **Appearance → DSI Hero Video** and still renders the hero on the home page via the Kadence `kadence_after_header` hook. Also applies the menu font.

- Fields: MP4, WebM, Poster, Height (vh), Overlay color + opacity, Headline, Subheadline, Alignment, Sticky header top-margin toggle, Menu font family + weight.
- No `register_meta`, no REST schema, no Customizer dependency.
- Make sure your menu font is loaded via Kadence or a fonts plugin.
