# Actions

Core is the shared module: it holds the models, support classes and providers
the other modules build on. It owns no business flow of its own, so there are
no write operations to put here. A single business step that several modules
share (one input, one outcome, no HTTP inside) would belong in this folder.
