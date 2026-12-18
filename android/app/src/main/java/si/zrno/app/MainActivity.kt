package si.zrno.app

import android.graphics.Bitmap
import android.os.Bundle
import android.util.LruCache
import android.view.View
import android.view.ViewGroup
import android.widget.ArrayAdapter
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
        val accountBack = onBackPressedDispatcher.addCallback(this, enabled = false) {
            if (accountModel.state.value.profile != null) {
                accountModel.cancel()
            } else {
                binding.coffeeTab.performClick()
            }
        }
        fun accountTab(open: Boolean) = with(binding) {
            shop.isVisible = !open
            accountPage.isVisible = open
            accountBack.isEnabled = open
            coffeeTab.isEnabled = open
            myAccount.isEnabled = !open
        }
        binding.coffeeTab.setOnClickListener { accountTab(false) }
        binding.myAccount.setOnClickListener { accountTab(true) }
        accountTab(savedInstanceState?.getBoolean("account") == true)
        lifecycleScope.launch {
            accountModel.state.collect { state ->
                screen.render(state)
                binding.accountLoading.isVisible = state.busy
                val feedback = state.message ?: state.notice?.let { getString(it) }
                binding.feedback.text = feedback
                binding.feedback.isVisible = feedback != null
                if (feedback != null) binding.accountPage.scrollTo(0, 0)
            }
        }
    }

    override fun onSaveInstanceState(outState: Bundle) {
        screen.rememberProfile()
        outState.putBoolean("account", binding.accountPage.isVisible)
        outState.putInt("coffeeId", selectedId)
        super.onSaveInstanceState(outState)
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
