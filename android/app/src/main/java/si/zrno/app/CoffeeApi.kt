package si.zrno.app

import android.graphics.Bitmap
import android.graphics.ImageDecoder
import org.json.JSONArray
import org.json.JSONObject
import java.io.IOException
import java.net.URL
import java.nio.ByteBuffer
import javax.net.ssl.HttpsURLConnection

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
    private val base = URL("https://zrno.local/")

    private fun download(path: String): ByteArray {
        val url = URL(base, path)
        if (!base.hasSameOrigin(url)) throw IOException()
        val connection = url.openConnection() as HttpsURLConnection
        try {
            connection.connectTimeout = 8000
            connection.readTimeout = 10000
            connection.instanceFollowRedirects = false
            when (connection.responseCode) {
                200 -> return connection.inputStream.use { it.readBytes() }
                404 -> throw java.io.FileNotFoundException()
                else -> throw IOException()
            }
        } finally {
            connection.disconnect()
        }
    }

    private fun URL.hasSameOrigin(other: URL) =
        protocol == other.protocol && host == other.host && port == other.port

    private fun coffee(json: JSONObject) = Coffee(
        json.getInt("id"),
        json.getString("name"),
        json.getString("origin"),
        json.getString("roast"),
        json.getInt("weightGrams"),
        json.getString("priceEur")
    )

    fun catalog(): List<Coffee> {
        val items = JSONArray(download("index.php/api/coffees").decodeToString())
        return List(items.length()) { coffee(items.getJSONObject(it)) }
    }

    fun detail(id: Int): CoffeeDetail {
        val json = JSONObject(download("index.php/api/coffees/$id").decodeToString())
        val images = json.getJSONArray("images")
        val photos = List(images.length()) {
            val image = images.getJSONObject(it)
            Photo(image.getString("path"), image.optString("alt_text"))
        }
        return CoffeeDetail(coffee(json), json.optString("description"), photos)
    }

    fun photo(path: String): Bitmap {
        val source = ImageDecoder.createSource(ByteBuffer.wrap(download(path)))
        return ImageDecoder.decodeBitmap(source) { decoder, info, _ ->
            // Velike fotografije pomanjšamo že med dekodiranjem.
            val size = maxOf(info.size.width, info.size.height)
            decoder.setTargetSampleSize((size + 1023) / 1024)
        }
    }
}
