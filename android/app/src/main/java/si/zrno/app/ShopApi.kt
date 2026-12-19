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

object ShopApi {
    const val MAX_QUANTITY = 65535

    fun cart(): Cart = parseCart(AccountApi.requestText("cart"))

    fun setQuantity(coffeeId: Int, quantity: Int, token: String): Cart {
        val data = JSONObject().put("quantity", quantity).put("cartToken", token)
        return parseCart(AccountApi.requestText("cart/items/$coffeeId", "PUT", data))
    }

    fun remove(coffeeId: Int, token: String): Cart =
        parseCart(AccountApi.requestText("cart/items/$coffeeId", "DELETE", cartToken = token))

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
