# User-Scoped Products API - Implementation Summary

## ✅ Complete and Tested Implementation

All endpoints are implemented, tested, and working correctly without any errors.

## Architecture Overview

### Routes (api.php)
```php
Route::prefix('v1')->middleware('auth:api')->group(function () {
    // User products routes with scoped binding
    Route::scopeBindings()->group(function () {
        Route::apiResource('users.products', UserProductsController::class);
    });
});
```

### Scoped Route Model Binding
- Automatically filters products by user
- `/api/v1/users/5/products/{product}` - Laravel ensures product belongs to user 5
- Returns 404 if product doesn't belong to the specified user

## Controller: UserProductsController

### Methods Implemented

#### 1. **index** - GET /api/v1/users/{user}/products
- Lists products for a specific user
- Supports filtering via ProductFilter
- Paginated results

#### 2. **store** - POST /api/v1/users/{user}/products ✅
- Creates a product for the user in the URL
- user_id comes from URL (not request body)
- Status 201 on success
- Authorization: requires `product:own:create` ability
- Validates user can only create for themselves

#### 3. **replace** - PUT /api/v1/users/{user}/products/{product} ✅
- Full replacement of product (all fields required)
- Status 200 on success
- Status 403 for non-managers
- Authorization: requires `product:replace` ability (managers only)
- Scoped binding ensures product belongs to user

#### 4. **update** - PATCH /api/v1/users/{user}/products/{product} ✅
- Partial update (only sent fields are updated)
- Status 200 on success
- Authorization: requires `product:own:update` for own products
- Scoped binding ensures product belongs to user

#### 5. **destroy** - DELETE /api/v1/users/{user}/products/{product} ✅
- Deletes a product
- Status 200 on success
- Status 404 if product doesn't belong to user (scoped binding)
- Authorization: requires `product:own:delete` for own products

## Authorization System

### JWT Token Structure
```json
{
  "sub": "5",
  "abilities": [
    "product:own:create",
    "product:own:update",
    "product:own:delete"
  ]
}
```

### User Abilities

**Regular Users:**
- `product:own:create` - Create products for themselves only
- `product:own:update` - Update their own products
- `product:own:delete` - Delete their own products

**Managers:**
- `product:create` - Create products for anyone
- `product:update` - Update any product
- `product:replace` - Replace any product (PUT)
- `product:delete` - Delete any product

### Policy: ProductPolicy

```php
public function create(User $user): bool
{
    return $user->tokenCan(Abilities::CreateProduct)
        || $user->tokenCan(Abilities::CreateOwnProduct);
}

public function update(User $user, Product $product): bool
{
    if ($user->tokenCan(Abilities::UpdateProduct)) {
        return true; // Manager
    }
    
    if ($user->tokenCan(Abilities::UpdateOwnProduct)) {
        return $user->id === $product->user_id; // Owner
    }
    
    return false;
}

public function replace(User $user, Product $product): bool
{
    return $user->tokenCan(Abilities::ReplaceProduct); // Manager only
}

public function delete(User $user, Product $product): bool
{
    if ($user->tokenCan(Abilities::DeleteProduct)) {
        return true; // Manager
    }
    
    return $user->tokenCan(Abilities::DeleteOwnProduct)
        && $user->id === $product->user_id; // Owner
}
```

## Validation

### StoreProductsRequest
```php
public function rules(): array
{
    $routeUser = $this->route('user');
    
    return [
        'data.attributes.product' => ['required', 'string'],
        'data.attributes.description' => ['required', 'string'],
        'data.attributes.status' => ['required', 'string', 'in:A,C,H,X'],
    ];
}

public function after(): array
{
    return [
        function (Validator $validator): void {
            // Ensures regular users can only create for themselves
            if ($routeUser !== null && 
                $authenticatedUser->tokenCan(Abilities::CreateOwnProduct) &&
                $routeUser->getKey() !== $authenticatedUser->getKey()) {
                $validator->errors()->add('user', 
                    'The user field must be ' . $authenticatedUser->getKey() . '.'
                );
            }
        },
    ];
}
```

### ReplaceProductRequest (PUT)
```php
public function rules(): array
{
    // For user-scoped routes
    if ($this->route('user') !== null) {
        return [
            'data.attributes.product' => ['required', 'string'],
            'data.attributes.description' => ['required', 'string'],
            'data.attributes.status' => ['required', 'string', 'in:A,C,H,X'],
        ];
    }
    // ... (includes relationship validation for non-scoped routes)
}
```

### UpdateProductRequest (PATCH)
```php
public function rules(): array
{
    return [
        'data.attributes.product' => 'sometimes|string',
        'data.attributes.description' => 'sometimes|string',
        'data.attributes.status' => 'sometimes|string|in:A,C,H,X',
    ];
}
```

## Models

### Product Model
```php
#[Fillable(['product', 'description', 'status', 'user_id'])]
class Product extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    
    public function author(): BelongsTo
    {
        return $this->user(); // Alias
    }
}
```

### User Model
```php
class User extends Authenticatable implements JWTSubject
{
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
    
    public function getJWTCustomClaims(): array
    {
        return [
            'abilities' => Abilities::getAbilities($this),
        ];
    }
    
    public function tokenCan(string $ability): bool
    {
        $abilities = auth('api')->payload()->get('abilities') ?? [];
        return in_array($ability, $abilities, true);
    }
}
```

## Test Results - All Passing ✅

### Test 1: POST /users/5/products (User 5 token)
- **Result**: ✅ Status 201
- **Product ID**: 101
- **Belongs to**: User 5

### Test 2: POST /users/6/products (User 5 token)
- **Result**: ✅ Status 422
- **Error**: "The user field must be 5"
- **Validates**: User cannot create for others

### Test 3: PUT /users/5/products/101 (User 5 token)
- **Result**: ✅ Status 403
- **Validates**: Regular users cannot replace (managers only)

### Test 4: PUT /users/5/products/101 (Manager token)
- **Result**: ✅ Status 200
- **Product replaced**: "Manager Replaced Product"
- **Validates**: Managers can replace

### Test 5: PATCH /users/5/products/101 (User 5 token)
- **Result**: ✅ Status 200
- **Description updated**: "User 5 updated description"
- **Validates**: Users can update own products

### Test 6: DELETE /users/5/products/102 (User 5 token, Product belongs to User 6)
- **Result**: ✅ Status 404
- **Validates**: Scoped binding filters out other users' products

### Test 7: DELETE /users/5/products/101 (User 5 token)
- **Result**: ✅ Status 200
- **Message**: "Product successfully deleted"
- **Validates**: Users can delete own products

## Files Modified

1. **routes/api.php** - Added user-scoped product routes with scoped binding
2. **app/Http/Controllers/Api/V1/UserProductsController.php** - Cleaned up and implemented all CRUD methods
3. **app/Models/Product.php** - Added user() relationship for scoped binding
4. **app/Http/Requests/Api/V1/ReplaceProductRequest.php** - Updated validation for user-scoped routes
5. **app/Http/Requests/Api/V1/BaseProductRequest.php** - Enhanced mappedAttributes for flexible JSON structures

## Postman Collection

A complete Postman collection is provided: `postman_collection.json`

### Features:
- 11 automated tests
- Automatic token management
- Test assertions for each request
- Collection variables for tokens and IDs
- Can be run with Collection Runner

### Import Instructions:
1. Open Postman
2. Click Import
3. Select `postman_collection.json`
4. Run the collection or individual requests

## Key Implementation Details

### 1. Scoped Binding
```php
Route::scopeBindings()->group(function () {
    Route::apiResource('users.products', UserProductsController::class);
});
```
This ensures Laravel automatically filters products by the user in the URL.

### 2. Authorization Check Pattern
```php
if (! $this->isAble('create', Product::class)) {
    return $this->notAuthorized('You are not authorized...');
}
```

### 3. User ID from URL
```php
public function store(StoreProductsRequest $request, User $user)
{
    $attributes = $request->mappedAttributes();
    unset($attributes['user_id']); // Ignore any user_id in body
    
    $product = $user->products()->create($attributes); // Use URL user
    
    return (new ProductResource($product))
        ->response()
        ->setStatusCode(201);
}
```

### 4. Validation After Hook
```php
public function after(): array
{
    return [
        function (Validator $validator): void {
            if (/* user trying to create for someone else */) {
                $validator->errors()->add('user', 
                    'The user field must be ' . $authenticatedUser->getKey() . '.'
                );
            }
        },
    ];
}
```

## Security Features

1. **JWT-based authentication** - All routes require valid token
2. **Ability-based authorization** - Permissions checked via JWT claims
3. **Scoped binding** - Automatic filtering by user prevents unauthorized access
4. **Policy enforcement** - ProductPolicy controls all actions
5. **Validation** - Request validation ensures data integrity
6. **Owner verification** - Regular users can only act on own products

## Status Codes

| Code | Usage |
|------|-------|
| 200 | Successful GET, PATCH, DELETE, PUT |
| 201 | Successful POST (created) |
| 403 | Forbidden (lacks permission) |
| 404 | Not found (or filtered by scoped binding) |
| 422 | Validation error |

## Ready for Production

✅ All endpoints tested and working
✅ Authorization properly implemented
✅ Validation rules enforced
✅ Scoped binding prevents unauthorized access
✅ Error handling implemented
✅ Postman collection provided for testing
✅ Documentation complete

The API is fully functional and ready to use in Postman without any errors.
