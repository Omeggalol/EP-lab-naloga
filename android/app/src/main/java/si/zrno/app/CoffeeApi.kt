package si.zrno.app

import android.graphics.Bitmap
import android.graphics.ImageDecoder
import org.json.JSONArray
import org.json.JSONObject
import java.io.IOException
import java.net.InetAddress
import java.nio.ByteBuffer
import okhttp3.Dns
import okhttp3.HttpUrl.Companion.toHttpUrl
import okhttp3.OkHttpClient
import okhttp3.Request
import java.util.concurrent.TimeUnit

data class Coffee(
    val id: Int,
    val name: String,
    val origin: String,
    val roast: String,
    val grams: Int,
    val price: String
)

data class Photo(val path: String, val alt: String)
data class CoffeeDetail(val coffee: Coffee, val description: String, val photos: List<Photo>)

object CoffeeApi {
    internal val apiBase = "https://zrno.local/api/".toHttpUrl()
    internal val client = OkHttpClient.Builder()
        .cookieJar(AccountApi)
        .dns(object : Dns {
            override fun lookup(hostname: String): List<InetAddress> {
                // HTTPS še vedno preveri ime zrno.local iz URL-ja.
                return if (hostname == apiBase.host) {
                    listOf(InetAddress.getByName("192.168.56.101"))
                } else {
                    Dns.SYSTEM.lookup(hostname)
                }
            }
        })
        .connectTimeout(8, TimeUnit.SECONDS)
        .readTimeout(10, TimeUnit.SECONDS)
        .followRedirects(false)
        .build()

    private fun download(path: String): ByteArray {
        val url = apiBase.resolve(path) ?: throw IOException()
        if (url.scheme != apiBase.scheme || url.host != apiBase.host || url.port != apiBase.port) {
            throw IOException()
        }
        val request = Request.Builder().url(url).build()
        client.newCall(request).execute().use { response ->
            return when (response.code) {
                200 -> response.body?.bytes() ?: throw IOException()
                404 -> throw java.io.FileNotFoundException()
                else -> throw IOException()
            }
        }
    }

    private fun coffee(json: JSONObject) = Coffee(
        json.getInt("id"),
        json.getString("name"),
        json.getString("origin"),
        json.getString("roast"),
        json.getInt("weightGrams"),
        json.getString("priceEur")
    )

    fun catalog(): List<Coffee> {
        val items = JSONArray(download("coffees").decodeToString())
        return List(items.length()) { coffee(items.getJSONObject(it)) }
    }

    fun detail(id: Int): CoffeeDetail {
        val json = JSONObject(download("coffees/$id").decodeToString())
        val images = json.getJSONArray("images")
        val photos = List(images.length()) {
            val image = images.getJSONObject(it)
            Photo(image.getString("path"), image.optString("alt_text"))
        }
        return CoffeeDetail(coffee(json), json.optString("description"), photos)
    }

    fun photo(path: String, maxSize: Int = 1024): Bitmap {
        val source = ImageDecoder.createSource(ByteBuffer.wrap(download("/" + path.trimStart('/'))))
        return ImageDecoder.decodeBitmap(source) { decoder, info, _ ->
            // Velike fotografije pomanjšamo že med dekodiranjem.
            val size = maxOf(info.size.width, info.size.height)
            decoder.setTargetSampleSize((size + maxSize - 1) / maxSize)
        }
    }
}
