package si.zrno.app

import android.view.LayoutInflater
import androidx.core.view.isVisible
import si.zrno.app.databinding.CartItemBinding
import si.zrno.app.databinding.CartPageBinding

class CartScreen(private val ui: CartPageBinding, private val model: ShopModel) {
    private val context = ui.root.context
    private val inflater = LayoutInflater.from(context)
    private var displayed: Cart? = null

    init {
        ui.cartRefresh.setOnClickListener { model.refreshCart() }
    }

    fun render(state: ShopState) = with(ui) {
        val cart = state.cart
        cartLoading.isVisible = state.busy
        cartRefresh.isEnabled = !state.busy
        val feedback = state.message ?: state.notice?.let { context.getString(it) }
            ?: context.getString(R.string.cart_empty).takeIf { cart?.items?.isEmpty() == true }
        cartFeedback.text = feedback
        cartFeedback.isVisible = feedback != null
        cartTotal.isVisible = cart != null
        cartTotal.text = cart?.let { context.getString(R.string.shop_total, euros(it.total)) }

        if (cart !== displayed) {
            displayed = cart
            cartItems.removeAllViews()
            cart?.items?.forEach { item ->
                val row = CartItemBinding.inflate(inflater, cartItems, true)
                row.itemName.text = context.getString(R.string.cart_item_name, item.name, item.weightGrams)
                row.itemAmount.text = context.getString(R.string.item_amount, item.quantity, euros(item.price))
                row.itemSubtotal.text = if (item.active) {
                    context.getString(R.string.item_subtotal, euros(item.subtotal))
                } else {
                    context.getString(R.string.unavailable_coffee)
                }
                row.decrease.isVisible = item.active
                row.increase.isVisible = item.active
                row.decrease.contentDescription = context.getString(R.string.decrease_quantity, item.name)
                row.increase.contentDescription = context.getString(R.string.increase_quantity, item.name)
                row.remove.contentDescription = context.getString(R.string.remove_coffee, item.name)
                row.decrease.setOnClickListener { model.setQuantity(item, item.quantity - 1) }
                row.increase.setOnClickListener { model.setQuantity(item, item.quantity + 1) }
                row.remove.setOnClickListener { model.remove(item) }
            }
        }
        cart?.items?.forEachIndexed { index, item ->
            val row = CartItemBinding.bind(cartItems.getChildAt(index))
            row.decrease.isEnabled = !state.busy && item.quantity > 1
            row.increase.isEnabled = !state.busy && item.quantity < ShopApi.MAX_QUANTITY
            row.remove.isEnabled = !state.busy
        }
    }
}

internal fun euros(value: String): String = value.replace('.', ',')
