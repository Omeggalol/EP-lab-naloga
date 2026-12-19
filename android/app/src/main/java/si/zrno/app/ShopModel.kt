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
        state.value = previous.copy(busy = true, message = null, notice = null)
        viewModelScope.launch {
            state.value = try {
                withContext(Dispatchers.IO) { action() }
            } catch (error: AccountError) {
                if (error.code == "not_logged_in") {
                    ShopState(expired = true)
                } else {
                    previous.copy(message = error.message)
                }
            } catch (_: IOException) {
                ShopState(notice = R.string.shop_error)
            } catch (_: JSONException) {
                ShopState(notice = R.string.shop_error)
            }
        }
    }
}
