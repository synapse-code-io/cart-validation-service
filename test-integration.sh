#!/bin/bash

# Integration test script for Cart Validation Service
# Tests all 8 test cases from specifications

BASE_URL="http://localhost:8080/api/cart/validate"
PASSED=0
FAILED=0

echo "=========================================="
echo "Cart Validation Service Integration Tests"
echo "=========================================="
echo ""

# Test 1: Simple cart without discount (FR, taxes included)
echo "Test 1: Simple cart without discount (FR, taxes included)"
RESPONSE=$(curl -s -X POST "$BASE_URL" -H "Content-Type: application/json" -d '{"items":[{"sku":"PROD-001","name":"Premium Widget","quantity":2,"unit_price":2999},{"sku":"PROD-002","name":"Basic Gadget","quantity":1,"unit_price":4999}],"country_code":"FR","taxes_included":true}')
echo "Response: $RESPONSE"
if echo "$RESPONSE" | grep -q '"subtotal": 10997' && echo "$RESPONSE" | grep -q '"total": 10997'; then
  echo "✅ PASSED"
  ((PASSED++))
else
  echo "❌ FAILED"
  ((FAILED++))
fi
echo ""

# Test 2: Percentage discount (SAVE10)
echo "Test 2: Percentage discount (SAVE10)"
RESPONSE=$(curl -s -X POST "$BASE_URL" -H "Content-Type: application/json" -d '{"items":[{"sku":"PROD-001","name":"Product","quantity":1,"unit_price":10000}],"discount_code":"SAVE10","country_code":"FR","taxes_included":true}')
echo "Response: $RESPONSE"
if echo "$RESPONSE" | grep -q '"subtotal": 10000' && echo "$RESPONSE" | grep -q '"amount": 1000' && echo "$RESPONSE" | grep -q '"total": 9000'; then
  echo "✅ PASSED"
  ((PASSED++))
else
  echo "❌ FAILED"
  ((FAILED++))
fi
echo ""

# Test 3: Fixed amount discount (FLAT500)
echo "Test 3: Fixed amount discount (FLAT500)"
RESPONSE=$(curl -s -X POST "$BASE_URL" -H "Content-Type: application/json" -d '{"items":[{"sku":"PROD-001","name":"Product","quantity":1,"unit_price":10000}],"discount_code":"FLAT500","country_code":"FR","taxes_included":true}')
echo "Response: $RESPONSE"
if echo "$RESPONSE" | grep -q '"subtotal": 10000' && echo "$RESPONSE" | grep -q '"amount": 500' && echo "$RESPONSE" | grep -q '"total": 9500'; then
  echo "✅ PASSED"
  ((PASSED++))
else
  echo "❌ FAILED"
  ((FAILED++))
fi
echo ""

# Test 4: Capped discount (WELCOME20)
echo "Test 4: Capped discount (WELCOME20)"
RESPONSE=$(curl -s -X POST "$BASE_URL" -H "Content-Type: application/json" -d '{"items":[{"sku":"PROD-001","name":"Product","quantity":1,"unit_price":100000}],"discount_code":"WELCOME20","country_code":"FR","taxes_included":true}')
echo "Response: $RESPONSE"
if echo "$RESPONSE" | grep -q '"subtotal": 100000' && echo "$RESPONSE" | grep -q '"amount": 1000'; then
  echo "✅ PASSED (discount capped at 1000)"
  ((PASSED++))
else
  echo "❌ FAILED"
  ((FAILED++))
fi
echo ""

# Test 5: Taxes added (DE, taxes_included=false)
echo "Test 5: Taxes added (DE, taxes_included=false)"
RESPONSE=$(curl -s -X POST "$BASE_URL" -H "Content-Type: application/json" -d '{"items":[{"sku":"PROD-001","name":"Product","quantity":1,"unit_price":10000}],"country_code":"DE","taxes_included":false}')
echo "Response: $RESPONSE"
if echo "$RESPONSE" | grep -q '"subtotal": 10000' && echo "$RESPONSE" | grep -q '"amount": 1900' && echo "$RESPONSE" | grep -q '"total": 11900'; then
  echo "✅ PASSED"
  ((PASSED++))
else
  echo "❌ FAILED"
  ((FAILED++))
fi
echo ""

# Test 6: Invalid discount code
echo "Test 6: Invalid discount code"
RESPONSE=$(curl -s -X POST "$BASE_URL" -H "Content-Type: application/json" -d '{"items":[{"sku":"PROD-001","name":"Product","quantity":1,"unit_price":10000}],"discount_code":"INVALID123","country_code":"FR","taxes_included":true}')
echo "Response: $RESPONSE"
if echo "$RESPONSE" | grep -q '"success": false' && echo "$RESPONSE" | grep -q 'INVALID_DISCOUNT_CODE'; then
  echo "✅ PASSED"
  ((PASSED++))
else
  echo "❌ FAILED"
  ((FAILED++))
fi
echo ""

# Test 7: Empty cart
echo "Test 7: Empty cart"
RESPONSE=$(curl -s -X POST "$BASE_URL" -H "Content-Type: application/json" -d '{"items":[],"country_code":"FR","taxes_included":true}')
echo "Response: $RESPONSE"
if echo "$RESPONSE" | grep -q '"success": false' && echo "$RESPONSE" | grep -q 'INVALID_CART'; then
  echo "✅ PASSED"
  ((PASSED++))
else
  echo "❌ FAILED"
  ((FAILED++))
fi
echo ""

# Test 8: Invalid quantity
echo "Test 8: Invalid quantity (zero)"
RESPONSE=$(curl -s -X POST "$BASE_URL" -H "Content-Type: application/json" -d '{"items":[{"sku":"PROD-001","name":"Product","quantity":0,"unit_price":10000}],"country_code":"FR","taxes_included":true}')
echo "Response: $RESPONSE"
if echo "$RESPONSE" | grep -q '"success": false' && echo "$RESPONSE" | grep -q 'INVALID_CART'; then
  echo "✅ PASSED"
  ((PASSED++))
else
  echo "❌ FAILED"
  ((FAILED++))
fi
echo ""

echo "=========================================="
echo "Test Results: $PASSED passed, $FAILED failed"
echo "=========================================="

if [ $FAILED -eq 0 ]; then
  exit 0
else
  exit 1
fi
