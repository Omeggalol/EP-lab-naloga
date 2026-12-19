package si.zrno.app

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import org.json.JSONException
import java.io.IOException

data class ShopState(
    val cart: Cart? = null,
    val checkout: Checkout? = null,
    val orderNumber: Long? = null,
    val orders: List<OrderSummary>? = null,
    val order: OrderDetail? = null,
    val busy: Boolean = false,
    val message: String? = null,
    val notice: Int? = null,
    val expired: Boolean = false
)

class ShopModel : ViewModel() {
    val state = MutableStateFlow(ShopState())

    fun clear() {
        state.value = ShopState()
    }

    fun refreshCart() = submit { ShopState(cart = ShopApi.cart()) }

    fun add(coffeeId: Int) = submit {
        // Količino in žeton pred dodajanjem preberemo s strežnika.
        val cart = ShopApi.cart()
        val quantity = cart.items.firstOrNull { it.coffeeId == coffeeId }?.quantity ?: 0
        if (quantity >= ShopApi.MAX_QUANTITY) {
            ShopState(cart = cart, notice = R.string.max_quantity)
        } else {
            changeCart { ShopApi.setQuantity(coffeeId, quantity + 1, cart.token) }
        }
    }

    fun setQuantity(item: CartItem, quantity: Int) {
        val cart = state.value.cart ?: return
        if (!item.active || quantity !in 1..ShopApi.MAX_QUANTITY || item !in cart.items) return
        submit { changeCart { ShopApi.setQuantity(item.coffeeId, quantity, cart.token) } }
    }

    fun remove(item: CartItem) {
        val cart = state.value.cart ?: return
        if (item !in cart.items) return
        submit { changeCart { ShopApi.remove(item.coffeeId, cart.token) } }
    }

    fun openCheckout() {
        val cart = state.value.cart ?: return
        if (!cart.canCheckout) return
        submit { checkout(cart) }
    }

    fun cancelCheckout() {
        state.value = state.value.copy(checkout = null, message = null)
    }

    fun confirmOrder(checkout: Checkout) {
        if (state.value.checkout !== checkout || state.value.cart == null) return
        submit {
            val orderNumber = try {
                ShopApi.placeOrder(checkout.token)
            } catch (error: AccountError) {
                if (error.code == "invalid_token" || error.code == "checkout_changed") {
                    return@submit checkout(ShopApi.cart(), error.message)
                }
                if (error.code == "not_logged_in") throw error
                return@submit ShopState(notice = R.string.order_uncertain)
            } catch (_: IOException) {
                return@submit ShopState(notice = R.string.order_uncertain)
            } catch (_: JSONException) {
                return@submit ShopState(notice = R.string.order_uncertain)
            }

            // Številko naročila prikažemo tudi, če osvežitev košarice spodleti.
            try {
                ShopState(cart = ShopApi.cart(), orderNumber = orderNumber)
            } catch (_: IOException) {
                ShopState(orderNumber = orderNumber, notice = R.string.shop_error)
            } catch (_: JSONException) {
                ShopState(orderNumber = orderNumber, notice = R.string.shop_error)
            }
        }
    }

    fun loadOrders() = submit { ShopState(orders = ShopApi.orders()) }

    fun loadOrder(id: Long) = submit { ShopState(order = ShopApi.order(id)) }

    private fun checkout(cart: Cart, message: String? = null): ShopState {
        if (!cart.canCheckout) return ShopState(cart = cart, message = message)
        return try {
            ShopState(cart = cart, checkout = ShopApi.checkout(), message = message)
        } catch (error: AccountError) {
            if (error.code != "cannot_checkout") throw error
            ShopState(cart = ShopApi.cart(), message = error.message)
        }
    }

    private fun changeCart(change: () -> Cart): ShopState {
        return try {
            ShopState(cart = change())
        } catch (error: AccountError) {
            if (error.code != "invalid_token" && error.code != "coffee_not_found") throw error
            ShopState(cart = ShopApi.cart(), message = error.message)
        }
    }

    private fun submit(action: () -> ShopState) {
        val previous = state.value
        if (previous.busy) return
        state.value = previous.copy(busy = true, checkout = null, message = null, notice = null)
        viewModelScope.launch {
            state.value = try {
                withContext(Dispatchers.IO) { action() }
            } catch (error: AccountError) {
                if (error.code == "not_logged_in") {
                    ShopState(expired = true)
                } else {
                    previous.copy(checkout = null, message = error.message)
                }
            } catch (_: IOException) {
                ShopState(notice = R.string.shop_error)
            } catch (_: JSONException) {
                ShopState(notice = R.string.shop_error)
            }
        }
    }
}
