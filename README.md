# WordPress Documentation Generation

## Setup Guide

1. Install the DocPilot Plugin. This helps us retrieve theme and plugin data via the REST API
2. Set up env variables:

```
WP_BASE_URL=http://localhost/wordpress
WP_USERNAME=
WP_PASSWORD=

GOOGLE_GENERATIVE_AI_API_KEY=
```

3. Install dependencies with Bun

```
bun i
```

4. Run the script

```
bun doc:generate
```

The handover document is saved to `handover.md`
