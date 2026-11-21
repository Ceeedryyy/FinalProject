# Quick Reference - User Products API

## 🚀 Server Running
```
http://127.0.0.1:8000
```

## 👥 Test Credentials

| Email | Password | ID | Role |
|-------|----------|----|----|
| thea32@example.net | password | 5 | User |
| norris50@example.org | password | 6 | User |
| manager@manager.com | password | 12 | Manager |

## 📋 API Endpoints

### Authentication
```
POST /api/v1/login
POST /api/v1/register
POST /api/v1/logout
POST /api/v1/refresh
GET  /api/v1/me
```

### User Products
```
GET    /api/v1/users/{user}/products       - List user's products
POST   /api/v1/users/{user}/products       - Create product (201)
GET    /api/v1/users/{user}/products/{id}  - Get one product
PUT    /api/v1/users/{user}/products/{id}  - Replace (managers only, 403 for users)
PATCH  /api/v1/users/{user}/products/{id}  - Update (200)
DELETE /api/v1/users/{user}/products/{id}  - Delete (200)
```

## 🔑 Authorization Header
```
Authorization: Bearer {token}
```

## 📝 Request Examples

### Login
```json
POST /api/v1/login
{
    "email": "thea32@example.net",
    "password": "password"
}
```

### Create Product (POST)
```json
POST /api/v1/users/5/products
Authorization: Bearer {user5_token}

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
✅ Status: **201 Created**

### Update Product (PATCH)
```json
PATCH /api/v1/users/5/products/101
Authorization: Bearer {user5_token}

{
    "data": {
        "attributes": {
            "description": "New Description"
        }
    }
}
```
✅ Status: **200 OK**

### Replace Product (PUT) - Manager Only
```json
PUT /api/v1/users/5/products/101
Authorization: Bearer {manager_token}

{
    "data": {
        "attributes": {
            "product": "New Title",
            "description": "New Description",
            "status": "C"
        }
    }
}
```
✅ Manager: **200 OK**  
❌ Regular User: **403 Forbidden**

### Delete Product
```json
DELETE /api/v1/users/5/products/101
Authorization: Bearer {user5_token}
```
✅ Own product: **200 OK**  
❌ Other user's product: **404 Not Found**

## ✅ Test Scenarios

| Scenario | User | URL | Expected |
|----------|------|-----|----------|
| Create product | User 5 | POST /users/5/products | 201 ✅ |
| Create for other user | User 5 | POST /users/6/products | 422 ✅ |
| Replace product | User 5 | PUT /users/5/products/101 | 403 ✅ |
| Replace product | Manager | PUT /users/5/products/101 | 200 ✅ |
| Update own product | User 5 | PATCH /users/5/products/101 | 200 ✅ |
| Delete other's product | User 5 | DELETE /users/5/products/{user6_id} | 404 ✅ |
| Delete own product | User 5 | DELETE /users/5/products/101 | 200 ✅ |

## 🎯 Status Codes

- **200** - Success (GET, PATCH, DELETE, PUT)
- **201** - Created (POST)
- **403** - Forbidden (no permission)
- **404** - Not Found (scoped binding)
- **422** - Validation Error

## 📦 Product Status Values
- **A** - Active
- **C** - Completed
- **H** - Hold
- **X** - Cancelled

## 🔐 Abilities

### Regular Users
- `product:own:create` - Create for themselves
- `product:own:update` - Update own products
- `product:own:delete` - Delete own products

### Managers
- `product:create` - Create for anyone
- `product:update` - Update any product
- `product:replace` - Replace any product (PUT)
- `product:delete` - Delete any product

## 🎨 Postman Collection
Import: `postman_collection.json`
- 11 automated tests
- Runs all scenarios
- Auto token management

## ✅ All Tests Verified
Every endpoint has been tested and works correctly.
The API is ready for use in Postman without errors.
