# Debug

Debug tools for Apitte, based on [Tracy debugger](https://github.com/nette/tracy).

## Setup

Install [tracy/tracy](https://github.com/nette/tracy) and register debug plugin. It works only if `api.debug` is enabled.

```neon
api:
    plugins:
        Apitte\Debug\DI\DebugPlugin:
            debug:
                panel: %debugMode%
                negotiation: %debugMode%
```

## Tracy

- bar panel - displays all routes (`panel: true`, disabled by default)
- blue screen panel - displays endpoint with invalid schema

## Negotiation

If you have [negotiation](./negotiation.md) plugin installed then you will be able to use two new suffixes (`negotiation: true`, enabled by default).
They are added to all endpoints automatically. Dump is returned with `text/html` content type and HTTP status 599.

With these suffixes you will also be able to see **Tracy bar**

`.debug`

- dumps whole `ApiResponse` object (and exception, if any)
- `example.com/api/v1/users.debug`

`.debugdata`

- dumps response entity (or displays Tracy BlueScreen on exception)
- `example.com/api/v1/users.debugdata`
