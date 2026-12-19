package si.zrno.app

import org.json.JSONArray
import org.json.JSONObject

data class CartItem(
    val coffeeId: Int,
    val name: String,
    val weightGrams: Int,
    val active: Boolean,
    val quantity: Int,
    val price: String,
    val subtotal: String
)

data class Cart(
    val items: List<CartItem>,
    val total: String,
    val canCheckout: Boolean,
    val token: String
)

data class Delivery(val name: String, val street: String, val postalCity: String)

data class PurchaseItem(val name: String, val quantity: Int, val price: String, val subtotal: String)

data class Checkout(
    val delivery: Delivery,
    val items: List<PurchaseItem>,
    val total: String,
    val token: String
)

data class OrderSummary(val id: Long, val createdAt: String, val statusLabel: String, val total: String)

data class OrderDetail(
    val summary: OrderSummary,
    val delivery: Delivery,
    val items: List<PurchaseItem>
)

object ShopApi {
    const val MAX_QUANTITY = 65535

    fun cart(): Cart = parseCart(AccountApi.requestText("cart"))

    fun setQuantity(coffeeId: Int, quantity: Int, token: String): Cart {
        val data = JSONObject().put("quantity", quantity).put("cartToken", token)
        return parseCart(AccountApi.requestText("cart/items/$coffeeId", "PUT", data))
    }

    fun remove(coffeeId: Int, token: String): Cart =
        parseCart(AccountApi.requestText("cart/items/$coffeeId", "DELETE", cartToken = token))

    fun checkout(): Checkout {
        val json = JSONObject(AccountApi.requestText("checkout"))
        return Checkout(
            parseDelivery(json.getJSONObject("delivery")),
            parsePurchaseItems(json.getJSONArray("items")),
            json.getString("totalEur"),
            json.getString("checkoutToken")
        )
    }

    fun placeOrder(token: String): Long {
        val data = JSONObject().put("checkoutToken", token)
        return JSONObject(AccountApi.requestText("orders", "POST", data)).getLong("id")
    }

    fun orders(): List<OrderSummary> {
        val orders = JSONArray(AccountApi.requestText("orders"))
        return List(orders.length()) { parseOrder(orders.getJSONObject(it)) }
    }

    fun order(id: Long): OrderDetail {
        val json = JSONObject(AccountApi.requestText("orders/$id"))
        return OrderDetail(
            parseOrder(json),
            parseDelivery(json.getJSONObject("delivery")),
            parsePurchaseItems(json.getJSONArray("items"))
        )
    }

    private fun parseOrder(json: JSONObject) = OrderSummary(
        json.getLong("id"),
        json.getString("createdAt"),
        json.getString("statusLabel"),
        json.getString("totalEur")
    )

    private fun parseDelivery(json: JSONObject) = Delivery(
        json.getString("name"),
        "${json.getString("street")} ${json.getString("houseNumber")}",
        "${json.getString("postalCode")} ${json.getString("city")}"
    )

    private fun parsePurchaseItems(items: JSONArray): List<PurchaseItem> = List(items.length()) {
        val item = items.getJSONObject(it)
        PurchaseItem(
            item.getString("name"),
            item.getInt("quantity"),
            item.getString("priceEur"),
            item.getString("subtotalEur")
        )
    }

    private fun parseCart(body: String): Cart {
        val json = JSONObject(body)
        return Cart(
            parseItems(json.getJSONArray("items")),
            json.getString("totalEur"),
            json.getBoolean("canCheckout"),
            json.getString("cartToken")
        )
    }

    private fun parseItems(items: JSONArray): List<CartItem> = List(items.length()) {
        val item = items.getJSONObject(it)
        CartItem(
            item.getInt("coffeeId"),
            item.getString("name"),
            item.getInt("weightGrams"),
            item.getBoolean("active"),
            item.getInt("quantity"),
            item.getString("priceEur"),
            item.getString("subtotalEur")
        )
    }
}
