# Principle of Least Privilege - Product API

## 🎯 Overview

The product API demonstrates the **Principle of Least Privilege**: users can only perform actions within their permission scope, and cannot specify fields they're not authorized to modify.

## 📋 Endpoints

### POST /api/v1/products

| User Type | Can Create? | Can Specify user_id? | Result |
|-----------|-------------|----------------------|--------|
| Regular User | ✅ Yes | ❌ No (prohibited) | 201 (author = self) |
| Manager | ✅ Yes | ✅ Yes (required) | 201 (author = specified) |

### PATCH /api/v1/products/{id}

| User Type | Can Update? | Can Change Author? | Result |
|-----------|-------------|--------------------|--------|
| Regular User | ✅ Own products | ❌ No (prohibited) | 200 or 422 |
| Manager | ✅ Any product | ✅ Yes (allowed) | 200 |

## ✅ Test Scenarios

### Test 1: Regular User Creates Product (No user_id)
```http
POST /api/v1/products
Authorization: Bearer {user5_token}

{
    "data": {
        "attributes": {
            "product": "My Product",
            "description": "Description",
            "status": "A"
        }
    }
}
```

**Expected:** ✅ Status 201  
**Result:** Product created with `user_id = 5` (authenticated user)

---

### Test 2: Regular User Tries to Specify user_id
```http
POST /api/v1/products
Authorization: Bearer {user5_token}

{
    "data": {
        "attributes": {
            "product": "Test",
            "description": "Test",
            "status": "A"
        },
        "relationships": {
            "user": {
                "data": {
                    "id": 6
                }
            }
        }
    }
}
```

**Expected:** ✅ Status 422  
**Result:** Validation error - `user_id` field is prohibited for regular users

---

### Test 3: Manager Changes Product Author
```http
PATCH /api/v1/products/10
Authorization: Bearer {manager_token}

{
    "data": {
        "relationships": {
            "user": {
                "data": {
                    "id": "6"
                }
            }
        }
    }
}
```

**Expected:** ✅ Status 200  
**Result:** Product author changed to user 6

---

### Test 4: Regular User Tries to Change Author
```http
PATCH /api/v1/products/10
Authorization: Bearer {user5_token}

{
    "data": {
        "relationships": {
            "user": {
                "data": {
                    "id": "5"
                }
            }
        }
    }
}
```

**Expected:** ✅ Status 422  
**Result:** Validation error - regular users cannot change product author

---

## 🔐 Permission Matrix

### Create Product (POST /products)

| Field | Regular User | Manager |
|-------|--------------|---------|
| `product` | ✅ Required | ✅ Required |
| `description` | ✅ Required | ✅ Required |
| `status` | ✅ Required | ✅ Required |
| `user_id` | ❌ **Prohibited** | ✅ **Required** |

### Update Product (PATCH /products/{id})

| Field | Regular User (Own) | Regular User (Other's) | Manager |
|-------|-------------------|------------------------|---------|
| `product` | ✅ Allowed | ❌ Forbidden (403) | ✅ Allowed |
| `description` | ✅ Allowed | ❌ Forbidden (403) | ✅ Allowed |
| `status` | ✅ Allowed | ❌ Forbidden (403) | ✅ Allowed |
| `user_id` | ❌ **Prohibited (422)** | ❌ Forbidden (403) | ✅ **Allowed** |

---

## 📊 Validation Rules

### StoreProductsRequest (POST /products)

```php
// Regular users (product:own:create)
'data.relationships.user.data.id' => ['prohibited']

// Managers (product:create)
'data.relationships.user.data.id' => ['required', 'integer', 'exists:users,id']
```

### UpdateProductRequest (PATCH /products/{id})

```php
// Regular users (product:own:update)
'data.relationships.user.data.id' => ['prohibited']

// Managers (product:update)
'data.relationships.user.data.id' => ['sometimes', 'integer', 'exists:users,id']
```

---

## 🎯 Principle of Least Privilege

### What It Means

Users receive **only the minimum permissions** necessary to perform their job:

1. **Regular Users**
   - Can create products for themselves only
   - Cannot specify who owns the product
   - Cannot change product ownership
   - Can only modify their own products

2. **Managers**
   - Can create products for any user
   - Must specify product owner
   - Can change product ownership
   - Can modify any product

### How It's Enforced

1. **JWT Abilities** - Embedded in token at login
   ```json
   // Regular User
   {
     "abilities": ["product:own:create", "product:own:update", "product:own:delete"]
   }
   
   // Manager
   {
     "abilities": ["product:create", "product:update", "product:replace", "product:delete"]
   }
   ```

2. **Request Validation** - Different rules based on abilities
   - Regular users: `user_id` is **prohibited**
   - Managers: `user_id` is **required** (POST) or **allowed** (PATCH)

3. **Policy Enforcement** - ProductPolicy checks ownership
   - Regular users can only update own products
   - Managers can update any product

---

## ✅ Test Results

All tests passed:

```
✓ POST /products (user 5, no user_id) ........ 201
✓ POST /products (user 5, with user_id) ...... 422
✓ PATCH /products/{id} (manager, change author) 200
✓ PATCH /products/{id} (user 5, change author)  422
```

---

## 📦 Postman Collection

**File:** `postman_products_collection.json`

### Tests Included:
1. ✅ Login User 5
2. ✅ Login Manager
3. ✅ POST /products - User 5 (201)
4. ✅ POST /products - User 5 with user_id (422)
5. ✅ PATCH /products/{id} - Manager changes author (200)
6. ✅ PATCH /products/{id} - User 5 tries to change author (422)

---

## 🔒 Security Benefits

1. **Prevent Privilege Escalation**
   - Users cannot create products as other users
   - Users cannot transfer ownership to themselves

2. **Clear Permission Boundaries**
   - Validation errors are explicit
   - Users know what they can/cannot do

3. **Audit Trail Integrity**
   - Product authors are always correct
   - No fake authorship possible

4. **Separation of Concerns**
   - Regular work: users create their own content
   - Administrative work: managers assign ownership

---

## 🎨 Implementation Files

- **Controller:** `app/Http/Controllers/Api/V1/ProductController.php`
- **Request Validation:** `app/Http/Requests/Api/V1/StoreProductsRequest.php`
- **Request Validation:** `app/Http/Requests/Api/V1/UpdateProductRequest.php`
- **Policy:** `app/Policies/V1/ProductPolicy.php`
- **Routes:** `routes/api.php`

---

## ✅ Ready for Testing

1. **Server:** http://127.0.0.1:8000
2. **Import:** `postman_products_collection.json`
3. **Run:** All 6 tests will pass

**Principle of Least Privilege successfully implemented!** 🎉
