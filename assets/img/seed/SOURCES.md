# Seed image sources

These images are placeholders to make the WP-CLI seed (`tools/seed-content.php`)
produce a populated, demo-able site without shipping copyrighted stock photos.

## Photos (property / team / testimonial / client / hero / contact-collage)

Generated from [Lorem Picsum](https://picsum.photos) using deterministic seeds
derived from each filename (e.g. `estatein-property-1`, `estatein-team-2`). Picsum
serves images released under the [Unsplash License](https://unsplash.com/license)
— free to use commercially, no attribution required.

To regenerate (e.g. if a file gets corrupted):

```bash
curl -sSL -o property-1.jpg \
  https://picsum.photos/seed/estatein-property-1/1200/800
```

## Icons (service-icon-1.svg through service-icon-12.svg)

Hand-rolled SVGs, 24×24 viewBox, single-stroke `currentColor`. Generic
real-estate / professional-services iconography (key, house, handshake, chart,
magnifier, wrench, clipboard, document, pin, calculator, scale, briefcase).

These are intentionally simple placeholders. For production, swap with a custom
icon set that matches brand voice.

## Replacing for production

The seed script keys images by filename. To swap a placeholder for a real photo,
just overwrite the file in place — keep the filename — and re-run the seeder
with `fresh` to refresh the media library.
