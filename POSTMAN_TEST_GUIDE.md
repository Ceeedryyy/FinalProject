# Laravel API - User Products Testing Guide

## Server Status
✅ **Server is running on http://127.0.0.1:8000**

## Test Users

| User ID | Email | Password | Role | Abilities |
|---------|-------|----------|------|-----------|
| 5 | thea32@example.net | password | Regular User | create own, update own, delete own |
| 6 | norris50@example.org | password | Regular User | create own, update own, delete own |
| 12 | manager@manager.com | password | Manager | Full CRUD on all products |

## Import Postman Collection

1. Open Postman
2. Click **Import** button (top left)
3. Select the file: `postman_collection.json`
4. The collection "Laravel API - User Products Complete Tests" will be imported

## Run All Tests

### Option 1: Run Collection Runner
1. Right-click on the collection
2. Select **Run collection**
3. Click **Run Laravel API - User Products Complete Tests**
4. All 11 tests will run in sequence with automatic assertions

### Option 2: Run Tests Individually
Click each request in order. Each has test assertions that will show PASS/FAIL.

## Test Scenarios Covered

### ✅ Test 1: POST /users/5/products - Success (201)
- **User**: User 5 (thea32@example.net)
- **Expected**: Status 201 - Product created
- **Validates**: 
  - Product is created successfully
  - user_id is automatically set to 5 from URL
  - No need to send user_id in body

### ✅ Test 2: POST /users/6/products - Validation Error (422)
- **User**: User 5 trying to create for User 6
- **Expected**: Status 422 - Validation Error
- **Validates**: 
  - Regular users can only create products for themselves
  - Error message: "The user field must be 5"

### ✅ Test 3: PUT /users/5/products/{id} - Forbidden (403)
- **User**: User 5 (regular user)
- **Expected**: Status 403 - Forbidden
- **Validates**: 
  - Only managers have `product:replace` ability
  - Regular users cannot use PUT (full replacement)

### ✅ Test 4: PUT /users/5/products/{id} - Manager Success (200)
- **User**: Manager
- **Expected**: Status 200 - Success
- **Validates**: 
  - Managers can replace any product
  - Product is fully replaced with new data

### ✅ Test 5: PATCH /users/5/products/{id} - Success (200)
- **User**: User 5 (owner)
- **Expected**: Status 200 - Success
- **Validates**: 
  - Users can update their own products
  - Partial updates work (only description changed)

### ✅ Test 6: DELETE /users/5/products/{user6_product} - Not Found (404)
- **User**: User 5 trying to delete User 6's product
- **Expected**: Status 404 - Not Found
- **Validates**: 
  - Scoped binding ensures products are filtered by user
  - Cannot access other users' products via the URL structure

### ✅ Test 7: DELETE /users/5/products/{id} - Success (200)
- **User**: User 5 (owner)
- **Expected**: Status 200 - Success
- **Validates**: 
  - Users can delete their own products
  - Returns success message

## JSON API Format

All requests follow JSON:API specification:

### POST/PATCH Request Format
```json
{
    "data": {
        "attributes": {
            "product": "Product Title",
            "description": "Product Description",
            "status": "A"
        }
    }
}
```

### PUT Request Format (for user-scoped routes)
```json
{
    "data": {
        "attributes": {
            "product": "Product Title",
            "description": "Product Description",
            "status": "A"
        }
    }
}
```

### Response Format
```json
{
    "data": {
        "type": "product",
        "id": "101",
        "attributes": {
            "product": "Product Title",
            "description": "Product Description",
            "status": "A",
            "createdAt": "2026-11-21T02:09:07.000000Z",
            "updatedAt": "2026-11-21T02:15:30.000000Z"
        },
        "relationships": {
            "author": {
                "data": {
                    "type": "user",
                    "id": "5"
                },
                "links": {
                    "self": "http://127.0.0.1:8000/api/v1/users/5"
                }
            }
        },
        "links": {
            "self": "http://127.0.0.1:8000/api/v1/products/101"
        }
    }
}
```

## Status Codes

| Code | Meaning | When |
|------|---------|------|
| 200 | OK | Successful GET, PATCH, DELETE |
| 201 | Created | Successful POST |
| 403 | Forbidden | User lacks permission |
| 404 | Not Found | Resource doesn't exist or scoped binding filtered it out |
| 422 | Validation Error | Request body failed validation |

## Authorization

All requests require a Bearer token in the Authorization header:

```
Authorization: Bearer <token>
```

Tokens are obtained by running the Login requests (Tests 1-3 in the collection).
The collection automatically stores tokens in variables:
- `{{user5_token}}`
- `{{user6_token}}`
- `{{manager_token}}`

## Key Features Demonstrated

### 1. **Scoped Route Model Binding**
- URL: `/api/v1/users/{user}/products/{product}`
- Laravel automatically ensures `{product}` belongs to `{user}`
- Returns 404 if product doesn't belong to user

### 2. **JWT-based Authorization**
- Abilities stored in JWT token
- No database lookup needed for permission checks
- Managers have broader abilities than regular users

### 3. **Policy-based Authorization**
- `ProductPolicy` defines who can do what
- Regular users: only own products
- Managers: all products

### 4. **Validation Rules**
- POST: All fields required + must create for self
- PUT: All fields required (full replacement)
- PATCH: Only sent fields validated (partial update)

## Troubleshooting

### Token Expired
If you get 401 errors, re-run the login requests (Tests 1-3) to get fresh tokens.

### Server Not Running
If you get connection errors:
```powershell
cd c:\Users\Joy\laravel-api
php artisan serve
```

### Database Reset
If you need to reset the database:
```powershell
php artisan migrate:fresh --seed
```

## Success Criteria

All 11 tests should PASS with the following results:

1. ✅ Login User 5 - 200 OK
2. ✅ Login User 6 - 200 OK
3. ✅ Login Manager - 200 OK
4. ✅ POST /users/5/products - 201 Created
5. ✅ POST /users/6/products (wrong user) - 422 Validation Error
6. ✅ PUT /users/5/products/{id} (regular user) - 403 Forbidden
7. ✅ PUT /users/5/products/{id} (manager) - 200 OK
8. ✅ PATCH /users/5/products/{id} - 200 OK
9. ✅ Create product for User 6 - 201 Created
10. ✅ DELETE /users/5/products/{user6_product} - 404 Not Found
11. ✅ DELETE /users/5/products/{id} - 200 OK

## All Tests Verified ✅

The implementation has been tested and all scenarios work correctly as specified.
