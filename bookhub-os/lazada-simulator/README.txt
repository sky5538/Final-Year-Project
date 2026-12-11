BookHub Lazada Simulator

Open in browser:
http://localhost/bookhub-os/lazada-simulator/

Mockoon environment: Lazada (localhost:3001)
Order route: POST http://localhost:3001/api/orders
This route is connected to the "Lazada to BookHub order webhook" callback.

The simulator reads the live catalogue from the existing BookHub books API.
Submitting checkout creates a real BookHub order and can reduce live stock.
Do not submit a checkout just to test the route.

API key setup:
The callback reads the Mockoon environment variable
MOCKOON_LAZADA_CHANNEL_API_KEY for its X-API-Key header. Set this variable
to the plaintext API key configured for the active "Lazada" channel in
BookHub. The channel key is stored hashed in BookHub and cannot be recovered
from the database. Until both values match, Mockoon will receive the request
but BookHub will reject the forwarded order.
