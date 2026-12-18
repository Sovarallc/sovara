# SOVARA World Map Interface

Sovara's founding map is a placeholder. The map container, SVG renderer and side-information panel are implemented. They can be replaced or extended without rebuilding the entire website.

## Data contract

**File:** `public_html/assets/map/world.geojson`

Expected geometry: GeoJSON `FeatureCollection`, with features of type `Polygon` or `MultiPolygon`.

**Coordinates:** fictional flat XY map, not geographic latitude/longitude. The initial viewport uses a 1000 × 640 coordinate area. Features can be situated outside it but may require changing the viewport and zoom constraints in `world-map.js`.

Example:

```json
{
  "type": "FeatureCollection",
  "features": [
    {
      "type": "Feature",
      "properties": {
        "name": "Northern Province",
        "label": "NORTHERN PROVINCE",
        "nation": "The Founding Kingdom of Sovara",
        "nation_id": 1,
        "acres": 1250000,
        "government": "Hereditary Monarchy",
        "description": "Provincial description",
        "capital": "Royal Capital"
      },
      "geometry": {
        "type": "Polygon",
        "coordinates": [[[100,100],[350,110],[340,300],[100,270],[100,100]]]
      }
    }
  ]
}
```

### Integration flow

1. Create an original map with your preferred terrain generator or digital art method.
2. Upload the full image through **Central Administration → World Map → Upload Map Background** (PNG/JPEG/WebP up to 5MB), then preserve legal country/province polygons in a separate vector dataset. An image alone won't tell Sovara where a country begins or ends.
3. Convert the polygons to Sovara XY GeoJSON matching the visual geographic image.
4. The founder uploads GeoJSON through **Central Administration → World Map**. The public Atlas reads the new file on refresh.
5. Later, add high-resolution terrain imagery / tiles to this same map component, keeping country IDs and borders as separate geometry layers.

The included SVG renderer is a functional **prototype**, not a production GIS engine or terrain generator. It supports wheel zoom, drag to pan, clicks, keyboard region selection, and the side panel. Very large maps should ultimately move to tile/canvas/WebGL rendering.

### Intended future integrations

- Territory generation by server-authorized country license workflow.
- New country polygon creation and persistent world-coordinate allocation.
- Terrain tiles, roads, settlement and building overlays.
- GIS geometry validation, coastline adjacency, border diplomacy, jurisdiction logic.
- Country-specific government maps, national construction permits, and province ownership.
- Transaction-safe world expansion with approvals and billing. None of these are part of the starter shell yet.

**Note:** Keep a backup of your GeoJSON before uploading a replacement; the uploader currently replaces the displayed map file. More advanced versioned map storage is a future feature.
