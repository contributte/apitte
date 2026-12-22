# Endpoints

Endpoint is representation of a unique url (like a `/api/v1/users`) and one or multiple operations (HTTP methods)

In our case endpoint is implemented as a [controller](#controllers) method.

## Controllers

Create base controller with root path to your api

- controller must implement `Apitte\Core\UI\Controller\IController`

```php
namespace App\Api\V1\Controllers;

use Apitte\Core\Annotation\Controller\Path;
use Apitte\Core\UI\Controller\IController;

#[Path("/api/v1")]
abstract class BaseV1Controller implements IController
{
}
```

Create an endpoint

- Controller must have attribute `#[Path()]` and be registered as service
- Method must have attributess `#[Path()]` and `#[Method()]`

```yaml
services:
    - App\Api\V1\Controllers\UsersController
```

```php
namespace App\Api\V1\Controllers;

use Apitte\Core\Annotation\Controller\Method;
use Apitte\Core\Annotation\Controller\Path;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Nette\Utils\Json;

#[Path("/users")]
class UsersController extends BaseV1Controller
{

    #[Path("/")]
    #[Method("GET")]
    public function index(ApiRequest $request, ApiResponse $response): ApiResponse
    {
        // This is an endpoint
        //  - its path is /api/v1/users/
        //  - it should be available on address example.com/api/v1/users/

        $response = $response->writeBody(Json::encode([
            [
                'id' => 1,
                'firstName' => 'John',
                'lastName' => 'Doe',
                'emailAddress' => 'john@doe.com',
            ],
            [
                'id' => 2,
                'firstName' => 'Elon',
                'lastName' => 'Musk',
                'emailAddress' => 'elon.musk@spacex.com',
            ],
        ]));

        return $response;
    }

}
```

**Tip** Use the `#[Path("/")]` attribute on a Controller and its method to target the homepage, e.q. `example.com/`.

### List of attributes

`#[Id]`
  - Must consist only of following characters: `a-z`, `A-Z`, `0-9`, `_`
  - Defined on class and method
  - Not used by Apitte for anything, it may just help you identify, group, etc. your endpoints

`#[Path]`
  - See example controllers above
  - Must consist only of following characters: `a-z`, `A-Z`, `0-9`, `-_/` and `{}` for parameters (e.g. `/users/{id}`), parameter name may contain only `a-z`, `A-Z`, `0-9`, `-_`
  - The `#[Path]` attribute can be used on:
    - abstract controller to define a group path for multiple controllers (e.g. `example.com/v1/...`)
    - final controller to define a path for that particular controller (e.g. `example.com/v1/users`)
    - method to define a path for a specific endpoint
  - This hierarchy is then used to build the schema and make routing possible.

`#[Method]`
  - Allowed HTTP method for endpoint
  - GET, POST, PUT, PATCH, DELETE, OPTIONS, HEAD
  - `#[Method("GET")]`
  - `#[Method(["POST", "PUT"])]`
  - Defined on method

`#[Tag]`
  - Used by [OpenApi](schema.md#openapi)
  - Could by also used by your custom logic
  - `#[Tag("name")]`
  - `#[Tag(name: "name", value: "value")]`
  - Defined on class and method

Mapping
  - Validate and map data from request and map data to response
  - `#[RequestParameter]`
  - `#[RequestBody]`
  - `#[Response]`
  - See [mapping](mapping.md) chapter for more info.

Negotiations
  - Response transformations
  - `#[Negotiation]`
  - See [negotiation](negotiation.md) chapter for details.

### Automatic controllers registration

It's boring to register each controller one by one as a service. You can make your life easier and use [contributte/di](https://github.com/contributte/di) and let register all controllers themself.

```sh
composer require contributte/di
```

Configure resource extension and profit.

```yaml
extensions:
    # This must be first extension!
    resource: Contributte\DI\Extension\ResourceExtension
    api: Apitte\Core\DI\ApiExtension

resource:
    resources:
        App\Api\V1\Controllers\:
            # where the classes are located
            paths: [%appDir%/Api/V1/Controllers]
```
