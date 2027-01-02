package si.zrno.app

import android.graphics.Bitmap
import android.os.Bundle
import android.util.LruCache
import android.view.View
import android.view.ViewGroup
import android.widget.ArrayAdapter
import androidx.activity.OnBackPressedCallback
import androidx.activity.viewModels
import androidx.activity.addCallback
import androidx.activity.enableEdgeToEdge
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.view.isVisible
import androidx.lifecycle.lifecycleScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.Job
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import org.json.JSONException
import si.zrno.app.databinding.ActivityMainBinding
import si.zrno.app.databinding.CoffeeBinding
import si.zrno.app.databinding.PhotoBinding
import java.io.FileNotFoundException
import java.io.IOException
import javax.net.ssl.SSLException

class MainActivity : AppCompatActivity() {
    private lateinit var binding: ActivityMainBinding
    private lateinit var screen: AccountScreen
    private val accountModel by viewModels<AccountModel>()
    private val shopModel by viewModels<ShopModel>()
    private lateinit var cartScreen: CartScreen
    private lateinit var ordersScreen: OrdersScreen
    private enum class Page { COFFEE, CART, ACCOUNT, ORDERS }
    private var selectedOrderId: Long? = null
    private var page = Page.COFFEE
    private var afterLogin: Page? = null
    private var pendingCoffeeId = 0
    private lateinit var pageBack: OnBackPressedCallback
    private var request: Job? = null
    private var selectedId = 0
    private val back by lazy {
        onBackPressedDispatcher.addCallback(this, enabled = false) { show(0) }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        binding = ActivityMainBinding.inflate(layoutInflater)
        setContentView(binding.root)
        ViewCompat.setOnApplyWindowInsetsListener(binding.root) { view, insets ->
            val bars = insets.getInsets(WindowInsetsCompat.Type.systemBars() or WindowInsetsCompat.Type.ime())
            view.setPadding(bars.left, bars.top, bars.right, bars.bottom)
            insets
        }
        binding.action.setOnClickListener { show(0, refresh = selectedId == 0) }
        binding.retry.setOnClickListener { show(selectedId, refresh = true) }
        binding.catalog.setOnItemClickListener { list, _, position, _ ->
            show((list.getItemAtPosition(position) as Coffee).id)
        }
        show(savedInstanceState?.getInt("coffeeId") ?: 0)
        screen = AccountScreen(binding.account, accountModel)
        cartScreen = CartScreen(binding.cartPage, shopModel)
        ordersScreen = OrdersScreen(binding.ordersPage, ::openOrders) { openOrders(selectedOrderId) }
        pageBack = onBackPressedDispatcher.addCallback(this, enabled = false) {
            if (shopModel.state.value.busy || accountModel.state.value.busy) return@addCallback
            if (page == Page.ACCOUNT && accountModel.state.value.profile != null) {
                accountModel.cancel()
            } else if (page == Page.ORDERS) {
                if (selectedOrderId != null) openOrders() else showPage(Page.ACCOUNT)
            } else {
                if (page == Page.ACCOUNT) cancelLogin()
                showPage(Page.COFFEE)
            }
        }
        binding.coffeeTab.setOnClickListener {
            cancelLogin()
            showPage(Page.COFFEE)
        }
        binding.cartTab.setOnClickListener { openCart() }
        binding.myAccount.setOnClickListener {
            cancelLogin()
            showPage(Page.ACCOUNT)
        }
        binding.addToCart.setOnClickListener { openCart(selectedId) }
        binding.account.myOrders.setOnClickListener { openOrders() }
        selectedOrderId = savedInstanceState?.getLong("orderId")?.takeIf { it > 0 }

        afterLogin = savedInstanceState?.getString("afterLogin")?.let(Page::valueOf)
        pendingCoffeeId = savedInstanceState?.getInt("pendingCoffeeId") ?: 0
        val restored = savedInstanceState?.getString("page")?.let(Page::valueOf) ?: Page.COFFEE
        if (restored in listOf(Page.CART, Page.ORDERS) && AccountApi.firstName == null) {
            requireLogin(restored)
        } else {
            showPage(restored)
        }

        lifecycleScope.launch {
            accountModel.state.collect { state ->
                screen.render(state)
                binding.accountLoading.isVisible = state.busy
                val feedback = state.message ?: state.notice?.let { getString(it) }
                    ?: getString(R.string.shop_login).takeIf { state.name == null && afterLogin != null }
                binding.feedback.text = feedback
                binding.feedback.isVisible = feedback != null
                if (feedback != null) binding.accountPage.scrollTo(0, 0)
                if (state.name != null) {
                    when (afterLogin) {
                        Page.CART -> openCart(pendingCoffeeId)
                        Page.ORDERS -> openOrders(selectedOrderId)
                        else -> Unit
                    }
                } else if (!state.busy && !shopModel.state.value.expired) {
                    shopModel.clear()
                }
                updateTabs()
            }
        }
        lifecycleScope.launch {
            shopModel.state.collect { state ->
                if (state.expired) {
                    shopModel.clear()
                    requireLogin(page)
                } else {
                    cartScreen.render(state)
                    ordersScreen.render(state, selectedOrderId)
                }
                updateTabs()
            }
        }
    }

    override fun onDestroy() {
        cartScreen.dispose()
        super.onDestroy()
    }

    override fun onSaveInstanceState(outState: Bundle) {
        screen.rememberProfile()
        outState.putString("page", page.name)
        outState.putString("afterLogin", afterLogin?.name)
        outState.putInt("pendingCoffeeId", pendingCoffeeId)
        outState.putInt("coffeeId", selectedId)
        selectedOrderId?.let { outState.putLong("orderId", it) }
        super.onSaveInstanceState(outState)
    }

    private fun openCart(coffeeId: Int = 0) {
        if (AccountApi.firstName == null) {
            requireLogin(Page.CART, coffeeId)
            return
        }
        cancelLogin()
        showPage(Page.CART)
        if (coffeeId == 0) shopModel.refreshCart() else shopModel.add(coffeeId)
    }

    private fun openOrders(id: Long? = null) {
        selectedOrderId = id
        if (AccountApi.firstName == null) {
            requireLogin(Page.ORDERS)
            return
        }
        cancelLogin()
        showPage(Page.ORDERS)
        if (id == null) shopModel.loadOrders() else shopModel.loadOrder(id)
    }

    private fun requireLogin(destination: Page, coffeeId: Int = 0) {
        afterLogin = destination
        pendingCoffeeId = coffeeId
        accountModel.cancel()
        showPage(Page.ACCOUNT)
        binding.feedback.setText(R.string.shop_login)
        binding.feedback.isVisible = true
    }

    private fun cancelLogin() {
        afterLogin = null
        pendingCoffeeId = 0
    }

    private fun showPage(destination: Page) = with(binding) {
        page = destination
        shop.isVisible = page == Page.COFFEE
        cartPage.root.isVisible = page == Page.CART
        accountPage.isVisible = page == Page.ACCOUNT
        ordersPage.root.isVisible = page == Page.ORDERS
        pageBack.isEnabled = page != Page.COFFEE
        updateTabs()
    }

    private fun updateTabs() = with(binding) {
        val busy = accountModel.state.value.busy || shopModel.state.value.busy
        coffeeTab.isSelected = page == Page.COFFEE
        cartTab.isSelected = page == Page.CART
        myAccount.isSelected = page == Page.ACCOUNT || page == Page.ORDERS
        coffeeTab.isEnabled = !busy && page != Page.COFFEE
        cartTab.isEnabled = !busy && page != Page.CART
        myAccount.isEnabled = !busy && page != Page.ACCOUNT
        addToCart.isEnabled = !busy
    }

    private fun show(id: Int, refresh: Boolean = false): Unit = with(binding) {
        request?.cancel()
        selectedId = id
        back.isEnabled = id != 0
        action.setText(if (id == 0) R.string.refresh else R.string.back)
        message.isVisible = false
        retry.isVisible = false
        detail.isVisible = false
        gallery.removeAllViews()
        // Ob vrnitvi ohranimo položaj v že naloženem seznamu.
        val reuse = id == 0 && !refresh && catalog.count > 0
        heading.isVisible = reuse
        catalog.isVisible = reuse
        loading.isVisible = !reuse
        if (!reuse) {
            request = lifecycleScope.launch {
                try {
                    if (id == 0) loadCatalog() else loadDetail(id)
                } catch (_: SSLException) {
                    showMessage(R.string.certificate)
                } catch (_: FileNotFoundException) {
                    showMessage(if (id == 0) R.string.error else R.string.missing)
                } catch (_: IOException) {
                    showMessage(R.string.error)
                } catch (_: JSONException) {
                    showMessage(R.string.error)
                }
            }
        }
    }

    private fun showMessage(resource: Int) = with(binding) {
        loading.isVisible = false
        message.setText(resource)
        message.isVisible = true
        retry.isVisible = selectedId != 0
    }

    private suspend fun loadCatalog() = with(binding) {
        val coffees = withContext(Dispatchers.IO) { CoffeeApi.catalog() }
        catalog.adapter = object : ArrayAdapter<Coffee>(this@MainActivity, 0, coffees) {
            private val previews = LruCache<Int, Bitmap>(24)

            override fun getView(position: Int, convertView: View?, parent: ViewGroup): View {
                val row = convertView?.let { CoffeeBinding.bind(it) }
                    ?: CoffeeBinding.inflate(layoutInflater, parent, false)
                val coffee = coffees[position]
                display(row, coffee)
                val image = row.preview
                if (image.tag != coffee.id) {
                    (image.getTag(R.id.preview) as? Job)?.cancel()
                    image.tag = coffee.id
                    val cached = previews.get(coffee.id)
                    image.setImageBitmap(cached)
                    image.isVisible = cached != null
                    if (cached == null) {
                        val job = lifecycleScope.launch {
                            val bitmap = withContext(Dispatchers.IO) {
                                try {
                                    // Seznam ne vrača slik. Prvo sliko dobimo iz podrobnosti.
                                    CoffeeApi.detail(coffee.id).photos.firstOrNull()?.let {
                                        CoffeeApi.photo(it.path, maxSize = 320)
                                    }
                                } catch (_: IOException) {
                                    null
                                } catch (_: JSONException) {
                                    null
                                }
                            }
                            if (bitmap != null) {
                                previews.put(coffee.id, bitmap)
                                image.setImageBitmap(bitmap)
                                image.isVisible = true
                            }
                        }
                        image.setTag(R.id.preview, job)
                    }
                }
                return row.root
            }
        }
        loading.isVisible = false
        heading.isVisible = true
        catalog.isVisible = coffees.isNotEmpty()
        if (coffees.isEmpty()) showMessage(R.string.empty)
    }

    private fun display(row: CoffeeBinding, coffee: Coffee) = with(row) {
        name.text = coffee.name
        facts.text = getString(R.string.facts, coffee.origin, coffee.grams)
        roast.text = getString(R.string.roast, coffee.roast)
        price.text = getString(R.string.price, coffee.price.replace('.', ','))
    }

    private suspend fun loadDetail(id: Int) = with(binding) {
        val data = withContext(Dispatchers.IO) { CoffeeApi.detail(id) }
        display(selected, data.coffee)
        description.text = data.description
        loading.isVisible = false
        detail.isVisible = true
        detail.scrollTo(0, 0)
        for (photo in data.photos) {
            val tile = PhotoBinding.inflate(layoutInflater, gallery, true)
            tile.placeholder.isVisible = false
            try {
                val bitmap = withContext(Dispatchers.IO) { CoffeeApi.photo(photo.path) }
                tile.image.setImageBitmap(bitmap)
                tile.image.contentDescription = photo.alt.ifBlank { data.coffee.name }
            } catch (_: IOException) {
                tile.placeholder.isVisible = true
            }
        }
    }
}
