# OpenApi

Convert Apitte schema to [OpenApi Schema](https://spec.openapis.org/oas/latest.html)
and add [Swagger UI](https://petstore.swagger.io) as [Tracy](https://github.com/nette/tracy) panel

## Setup

Install and register OpenApi plugin.

```neon
api:
    plugins:
        Apitte\OpenApi\DI\OpenApiPlugin:
```

## OpenApi version

Apitte generates OpenAPI 3.0 documents by default. Declare the version in your definition
to generate 3.1:

```neon
api:
    plugins:
        Apitte\OpenApi\DI\OpenApiPlugin:
            definition:
                openapi: '3.1.1'
```

The declared version drives both the `openapi` field of the document and the shape of
generated entity schemas, because 3.1 dropped the `nullable` keyword in favour of
JSON Schema 2020-12:

| PHP type | 3.0 | 3.1 |
|---|---|---|
| `?string` | `{nullable: true, type: string}` | `{type: [string, null]}` |
| `?Foo` | `{nullable: true, type: object, properties: …}` | `{type: [object, null], properties: …}` |
| `string[]\|null` | `{nullable: true, type: array, items: …}` | `{type: [array, null], items: …}` |
| `int\|float\|null` | `{nullable: true, anyOf: […]}` | `{anyOf: […, {type: null}]}` |
| `(A&B)\|null` | `{nullable: true, anyOf: […]}` | `{anyOf: […, {type: null}]}` |
| `mixed` | `{nullable: true}` | `{type: [null, boolean, object, array, number, string]}` |

The version is read from definitions before entity schemas are generated, so declaring it
in `definition` or in a file listed under `files` both work. Declaring it in an `OpenApi`
attribute on a controller does **not** affect schema generation — controller attributes are
merged while schemas are already being generated.

## Usage

### SchemaBuilder

You can get whole schema from SchemaBuilder service.

```php
use Apitte\OpenApi\ISchemaBuilder;

/** @var ISchemaBuilder $schemaBuilder */
$openApi = $schemaBuilder->build();
```

### Definitions

There are many ways how to define open api schema.

You can write **raw** OpenApi.

- [Config](#config)
- [External Files](#external-files)
- [OpenApi Attributes](#openapi-attributes)

Or you can let the plugin do for you in **dynamic** way.

- [Core Attributes](#core-attributes)
- [Entity Attributes](#entity-attributes)

Also you can write your **own** definition.

- [Custom](#custom-definition)

#### Config

You can easily define whole schema (or part) directly in extension config.

```neon
api:
    plugins:
        Apitte\OpenApi\DI\OpenApiPlugin:
            definition:
                openapi: "3.0.2"
                info:
                    title: My awesome OpenApi specification
                    version: "1.0.0"
                ...
```

#### External Files

Define whole OpenApi schema (or part) in external files.

```neon
api:
    plugins:
        Apitte\OpenApi\DI\OpenApiPlugin:
            files:
                - %appDir%/openApi/petstore.neon
                - %appDir%/openApi/petstoreExtended.yaml
                - %appDir%/openApi/petstoreAdmin.json
```

Supported types are `neon`, `yaml` and `json`.

#### OpenApi-Attributes

This definition comes from core, but use only `OpenApi` attribute.

```php
use Apitte\Core\Annotation\Controller\Method;
use Apitte\Core\Annotation\Controller\OpenApi;
use Apitte\Core\Annotation\Controller\Path;
use Apitte\Core\Annotation\Controller\RequestParameter;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Apitte\Negotiation\Http\ArrayEntity;

#[Path("/")]
#[OpenApi(<<<'EOT'
    info:
       title: Defined by controller attribute
       version: '1.0.0'
EOT)]
final class HomeController extends BaseV1Controller
{

    #[Path("/")]
    #[Method("GET")]
    #[OpenApi(<<<'EOT'
        summary: Defined specific endpoint
        operationId: listPets
        tags:
           - pets
        parameters:
            -
                name: limit
                in: query
                description: 'How many items to return at one time (max 100)'
                required: false
                schema:
                    type: integer
                    format: int32
        responses:
            '200':
                description: A paged array of pets
                headers:
                    x-next:
                        description: A link to the next page of responses
                        schema:
                            type: string
                content:
                    application/json:
                        schema:
                            $ref: '#/components/schemas/Pets'
            default:
                description: unexpected error
                content:
                    application/json:
                        schema:
                            $ref: '#/components/schemas/Error'
    EOT)]

    public function index(ApiRequest $request, ApiResponse $response): ApiResponse
    {
        return $response->withEntity(ArrayEntity::from(['data' => ['Welcome']]));
    }

}
```

#### Core-Attributes

This definition is based on PHP attributes, which are parts of core.

```php
use Apitte\Core\Annotation\Controller\Method;
use Apitte\Core\Annotation\Controller\Path;
use Apitte\Core\Annotation\Controller\RequestBody;
use Apitte\Core\Annotation\Controller\Response;
use Apitte\Core\Annotation\Controller\Tag;
use Apitte\Core\Http\ApiRequest;

#[Path("/users")]
#[Tag("User")]
final class UserDetailController extends BaseV1Controller
{

    #[Path("/create")]
    #[Method("POST")]
    #[RequestBody(required: true, description: "Sample request")]
    #[Response(code: "200", description: "Success")]
    #[Response(code: "404", description: "Not found")]
    public function detail(ApiRequest $request): array
    {
        return [];
    }

}
```

#### Entity-Attributes

Same as CoreDefinition but it use `entity` in `RequestBody` & `Response` attribute.

```php
use Apitte\Core\Annotation\Controller\Method;
use Apitte\Core\Annotation\Controller\Path;
use Apitte\Core\Annotation\Controller\RequestBody;
use Apitte\Core\Annotation\Controller\Response;
use Apitte\Core\Http\ApiRequest;

#[Path("/users")]
final class UserDetailController extends BaseV1Controller
{

    #[Path("/create")]
    #[Method("POST")]
    #[RequestBody(required: true, description: "Sample request", entity: \App\Controllers\Entity\User::class)]
    #[Response(code: "200", description: "Success", entity: \App\Controllers\Entity\User::class)]
    #[Response(code: "404", description: "Not found")]
    public function detail(ApiRequest $request): array
    {
        return [];
    }

}
```

Entity is loaded by reflection, it loads all public properties using `EntityAdapter`.

- Property types are read from native types and `@var` phpdoc (including `Type[]` and `array<string, Type>`).
- `DateTimeInterface` is described as `string` with `date-time` format.
- Enums are described by their values (backed enums) or case names (pure enums, they have to be converted by your code, see [RequestBody](mapping.md#requestbody)).
- If [contributte/validator](https://github.com/contributte/validator) (or plain [symfony/validator](https://symfony.com/doc/current/validation.html)) is installed, constraints of properties are described too:

| Constraint | Schema |
|---|---|
| `NotBlank` | `minLength: 1` (`minItems: 1` for arrays) |
| `Length` | `minLength`, `maxLength` (only when counting code points in UTF-8, `maxLength` not with `normalizer`) |
| `Count` | `minItems`, `maxItems` |
| `Range`, `GreaterThanOrEqual`, `LessThanOrEqual`, `PositiveOrZero`, `NegativeOrZero` | `minimum`, `maximum` |
| `GreaterThan`, `LessThan`, `Positive`, `Negative` | `exclusiveMinimum`, `exclusiveMaximum` (booleans in OpenAPI 3.0, numbers in 3.1) |
| `DivisibleBy` | `multipleOf` (only integers of integer properties, floats are compared with a tolerance) |
| `IdenticalTo` | `enum` with the single value |
| `EqualTo` | `enum` with the single value (only non-numeric strings of string properties, the comparison is loose) |
| `NotEqualTo` | `not` with `enum` of the value |
| `NotIdenticalTo` | `not` with `enum` of the value (only strings of string properties and booleans of boolean properties, JSON Schema compares numbers by value) |
| `IsTrue`, `IsFalse` | `enum: [true]` / `enum: [false]` of booleans, `[1]` / `[0]` of integers, `['1']` / `['0']` of strings |
| `IsNull` | `enum: [null]` |
| `Type` | nullable `type` of otherwise untyped schemas (e.g. array items), `array` and `list` as array or object, `numeric` is not described |
| `Choice` | `enum` (`items.enum`, `minItems` and `maxItems` for multiple choices; not with `callback` or objects such as enum cases) |
| `Regex` | `pattern` converted to ECMA-262 (only a safe subset of PCRE, not with modifiers other than `u`, `D`, `U` and `S` or with `normalizer`) |
| `Email`, `Uuid`, `Ip`, `Date` | `format` (not with `normalizer`, `Email` only in the `strict` mode, `Uuid` only if strict) |
| `Ulid`, `MacAddress`, `Week`, `Isin`, `Country`, `Currency` | `pattern` (the format only, checksums and code lists are not described) |
| `All` | constraints of `items` |
| `Collection` | `properties`, `required` and `additionalProperties`, `type: object` only with a required non-integer field (request bodies are decoded to PHP arrays, so JSON arrays may be valid too) |
| `AtLeastOneOf` | `anyOf` |
| `Sequentially`, `Compound` | nested constraints |

Comparisons with a `propertyPath` or with non-numeric values (e.g. dates) are not described, the stricter of several limits (including lengths and counts) is kept.
Validators of most constraints skip `null`, so `enum` of nullable properties includes `null`.
Validators of formats and patterns skip also an empty string, so `pattern` allows it unless it is rejected by other constraint (e.g. `NotBlank`).
`format` does not allow it, JSON Schema validators reject the empty string only if they assert formats. Add `NotBlank` if the value is required.
Constraints which cannot be expressed by a schema are skipped, so the schema never rejects a value accepted by the validator:
`Callback`, `Expression`, `ExpressionSyntax`, `When`, `NotCompromisedPassword`, `PasswordStrength`, `NoSuspiciousCharacters`,
`Charset`, `WordCount`, `Json`, `Yaml`, `Luhn`, `Iban`, `Bic`, `Isbn`, `Issn`, `CardScheme`, `CssColor`, `Cidr`, `Language`, `Locale`,
`Timezone`, `DateTime` and `Time` (their formats differ from JSON Schema formats), `Hostname` (accepts a trailing dot), `Url` (accepts e.g. `[]` in queries),
`Unique` (compares strictly, unlike `uniqueItems`), `File`, `Image`, `Video`, `NotNull` and `Blank`.

The converted `pattern` allows a trailing newline unless the `D` modifier is used (`$` matches before it in PCRE).
Patterns with the `u` modifier may use Unicode general categories (`\p{L}`), so they need a JSON Schema validator using the `u` flag.
`Email` is described only in the `strict` mode, the `html5` and `loose` modes accept addresses invalid by RFC 5321 (e.g. `a..b@example.com`).
Nested entities are described by their types, their constraints only if the validator cascades into them (`Valid` or `Cascade`).

Only constraints of the `Default` validation group are described. If you validate request entities with other groups
(`SymfonyValidator::setGroups()`), describe the same groups in the schema:

```yaml
services:
    api.openapi.entityAdapter: Apitte\OpenApi\SchemaDefinition\Entity\EntityAdapter(validationGroups: [Default, input])
```

You can redefine entity adapter by interface. `getMetadata()` receives the document's
OpenAPI version as its second argument — a custom implementation is responsible for
emitting nullability in the shape that version expects.

Parameter schemas are created by `ISchemaType`. Custom parameter types registered through
`CoreMappingPlugin` fall back to `type: string`; implement `ISchemaType` to describe them
differently.

#### Custom Definition

If you need, you can add your definition using `IDefinition` interface.

Definitions listed in `definitions` replace the default ones (base, core, `files` and `definition`).

```neon
api:
    plugins:
        Apitte\OpenApi\DI\OpenApiPlugin:
            definitions:
                - Apitte\OpenApi\SchemaDefinition\BaseDefinition
                - Apitte\OpenApi\SchemaDefinition\CoreDefinition
                - App\Api\OpenApi\MyDefinition
```

### Tracy SwaggerUI Panel

You can configure Swagger UI with a few optional parameters. Panel is registered only if `api.debug` is enabled.

```yaml
api:
    plugins:
        Apitte\OpenApi\DI\OpenApiPlugin:
            swaggerUi:
                panel: %debugMode% #activate Tracy panel in debug mode
                url: null # default url
                expansion: list # list|full|none
                filter: true # true|false|string
                title: My API v2
```

### OpenApi Controller Endpoint

You will probably need to provide your open api schema outside from your app.

Create controller for this case.

```php
use Apitte\Core\Annotation\Controller\Method;
use Apitte\Core\Annotation\Controller\Path;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Apitte\Core\UI\Controller\IController;
use Apitte\OpenApi\ISchemaBuilder;

#[Path("/openapi")]
final class OpenApiController implements IController
{

    public function __construct(
        private readonly ISchemaBuilder $schemaBuilder,
    )
    {
    }

    #[Path("/")]
    #[Method("GET")]
    public function index(ApiRequest $request, ApiResponse $response): ApiResponse
    {
        $openApi = $this->schemaBuilder->build();
        return $response->writeJsonBody($openApi->toArray());
    }

}
```
