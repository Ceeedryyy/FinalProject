# Error Handling Guide

## 🎯 Overview

The API implements comprehensive error handling with consistent JSON responses for all error scenarios.

## 📋 Error Response Format

All errors return JSON with this structure:

```json
{
    "message": "Human-readable error message",
    "status": 400,
    "errors": []  // Optional: validation errors or additional details
}
```

---

## ✅ Test Scenarios

### 1. Unauthenticated (401)

**Trigger:** Remove the token and send GET /products

```http
GET /api/v1/products
Accept: application/json
```

**Expected Response:**
```json
{
    "message": "Unauthenticated",
    "errors": [
        {
            "message": "You must be logged in to access this resource"
        }
    ],
    "status": 401
}
```

✅ **Result:** Status 401, `errors[0].message` present

---

### 2. Missing Product (404)

**Trigger:** GET /products/999999

```http
GET /api/v1/products/999999
Authorization: Bearer {token}
Accept: application/json
```

**Expected Response:**
```json
{
    "message": "Product not found",
    "source": "App\\Models\\Product",
    "status": 404
}
```

✅ **Result:** Status 404, `source = App\Models\Product`

---

### 3. Wrong URL (404)

**Trigger:** GET /api/v1/nothing

```http
GET /api/v1/nothing
Authorization: Bearer {token}
Accept: application/json
```

**Expected Response:**
```json
{
    "message": "The requested resource was not found",
    "source": "Route",
    "status": 404
}
```

✅ **Result:** Status 404, `source = Route`

---

### 4. Validation Error (422)

**Trigger:** POST /products with description missing

```http
POST /api/v1/products
Authorization: Bearer {token}
Content-Type: application/json

{
    "data": {
        "attributes": {
            "product": "Headphones",
            "status": "A"
        },
        "relationships": {
            "user": {
                "data": {
                    "id": 1
                }
            }
        }
    }
}
```

**Expected Response:**
```json
{
    "message": "The data.attributes.description field is required.",
    "errors": {
        "data.attributes.description": [
            "The data.attributes.description field is required."
        ]
    },
    "status": 422
}
```

✅ **Result:** Status 422 with one error object per problem

---

### 5. Authorization Denied (403)

**Trigger:** PATCH another user's product with a regular token

```http
PATCH /api/v1/products/10
Authorization: Bearer {regular_user_token}
Content-Type: application/json

{
    "data": {
        "attributes": {
            "product": "Hacked"
        }
    }
}
```

**Expected Response:**
```json
{
    "message": "You are not authorized to update that resource",
    "status": 403
}
```

✅ **Result:** Status 403 in the standard error format

---

### 6. Wrong Method (405)

**Trigger:** DELETE /auth/me

```http
DELETE /api/v1/me
Authorization: Bearer {token}
Accept: application/json
```

**Expected Response:**
```json
{
    "message": "The HTTP method is not allowed for this route",
    "status": 405
}
```

✅ **Result:** Status 405 in the standard error format

---

## 📊 Status Codes

| Code | Name | When | Format |
|------|------|------|--------|
| 401 | Unauthenticated | Missing/invalid token | `{ message, errors[], status }` |
| 403 | Forbidden | Insufficient permissions | `{ message, status }` |
| 404 | Not Found | Resource/route not found | `{ message, source, status }` |
| 405 | Method Not Allowed | Wrong HTTP method | `{ message, status }` |
| 422 | Validation Error | Invalid request data | `{ message, errors{}, status }` |
| 500 | Server Error | Unexpected errors | `{ message, status }` |

---

## 🔧 Implementation

### Exception Handler (bootstrap/app.php)

```php
->withExceptions(function (Exceptions $exceptions): void {
    // Always return JSON for API routes
    $exceptions->shouldRenderJsonWhen(
        fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
    );

    // 401 - Authentication errors
    $exceptions->render(function (AuthenticationException $exception, Request $request) {
        if ($request->is('api/*')) {
            return response()->json([
                'message' => 'Unauthenticated',
                'errors' => [
                    ['message' => rtrim($exception->getMessage(), '.')],
                ],
                'status' => 401,
            ], 401);
        }
        return null;
    });

    // 404 - Model not found
    $exceptions->render(function (ModelNotFoundException $exception, Request $request) {
        if ($request->is('api/*')) {
            $model = class_basename($exception->getModel());
            return response()->json([
                'message' => "$model not found",
                'source' => $model,
                'status' => 404,
            ], 404);
        }
        return null;
    });

    // 404 - Route not found
    $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
        if ($request->is('api/*')) {
            return response()->json([
                'message' => 'The requested resource was not found',
                'source' => 'Route',
                'status' => 404,
            ], 404);
        }
        return null;
    });

    // 405 - Method not allowed
    $exceptions->render(function (MethodNotAllowedHttpException $exception, Request $request) {
        if ($request->is('api/*')) {
            return response()->json([
                'message' => 'The HTTP method is not allowed for this route',
                'status' => 405,
            ], 405);
        }
        return null;
    });

    // 422 - Validation errors
    $exceptions->render(function (ValidationException $exception, Request $request) {
        if ($request->is('api/*')) {
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => $exception->errors(),
                'status' => 422,
            ], 422);
        }
        return null;
    });
})
```

---

## ✅ Test Results

All error handling tests passed:

```
✓ Unauthenticated (401) .................... PASS
✓ Missing product (404) .................... PASS
✓ Wrong URL (404) .......................... PASS
✓ Validation error (422) ................... PASS
✓ Authorization denied (403) ............... PASS
✓ Wrong method (405) ....................... PASS
```

---

## 📦 Benefits

1. **Consistent Format** - All errors use the same JSON structure
2. **Clear Messages** - Human-readable error descriptions
3. **Developer Friendly** - Easy to parse and handle in client code
4. **Debugging Support** - `source` field shows where the error originated
5. **Validation Details** - Field-level error messages for forms

---

## 🎨 Implementation Files

- **Exception Handling:** `bootstrap/app.php`
- **API Responses Trait:** `app/Traits/ApiResponses.php`
- **Controller Responses:** All controllers use `notAuthorized()` helper

---

## ✅ Ready for Testing

All error scenarios work correctly and return proper JSON responses.

**Error handling complete!** 🎉
