import React, { useEffect, useState } from "react";
import {
  Search, ShoppingBag, Heart, UserRound, Menu, ArrowRight,
  Truck, ShieldCheck, RefreshCw, Headphones, Star, X, Plus, Minus, Trash2, LogOut
} from "lucide-react";
import "./index.css";

const API = import.meta.env.DEV ? "/api/" : "/BagHub/api/";
const categories = [
  { name: "Backpacks", image: "https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=600" },
  { name: "Handbags", image: "https://images.unsplash.com/photo-1584917865442-de89df76afd3?w=600" },
  { name: "Laptop Bags", image: "https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=600" },
  { name: "Travel Bags", image: "https://images.unsplash.com/photo-1553531384-411a247ccd73?w=600" },
  { name: "Wallets", image: "https://images.unsplash.com/photo-1627123424574-724758594e93?w=600" }
];

function CustomerApp() {
  const [products, setProducts] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const [search, setSearch] = useState("");
  const [wishlist, setWishlist] = useState(() => JSON.parse(localStorage.getItem("baghub_wishlist") || "[]"));
  const [cart, setCart] = useState(() => JSON.parse(localStorage.getItem("baghub_cart") || "[]"));
  const [category, setCategory] = useState("All");
  const [selectedProduct, setSelectedProduct] = useState(null);
  const [panel, setPanel] = useState("");
  const [quantity, setQuantity] = useState(1);
  const [user, setUser] = useState(null);
  const [registerMode, setRegisterMode] = useState(false);
  const [authForm, setAuthForm] = useState({ name: "", email: "", phone: "", password: "" });
  const [authMessage, setAuthMessage] = useState("");
  const [authBusy, setAuthBusy] = useState(false);
  const [checkoutForm, setCheckoutForm] = useState({ name: "", phone: "", address: "", pincode: "" });
  const [orders, setOrders] = useState([]);
  const [orderMessage, setOrderMessage] = useState("");
  const [orderBusy, setOrderBusy] = useState(false);
  const [trackingOrderId, setTrackingOrderId] = useState(null);

  useEffect(() => {
    localStorage.setItem("baghub_cart", JSON.stringify(cart));
  }, [cart]);

  useEffect(() => {
    localStorage.setItem("baghub_wishlist", JSON.stringify(wishlist));
  }, [wishlist]);

  useEffect(() => {
    fetch(API + "products.php")
      .then(response => {
        if (!response.ok) throw new Error("Unable to connect to the store.");
        return response.json();
      })
      .then(data => {
        if (!data.success) throw new Error(data.message || "Unable to load products.");
        setProducts(data.products.map(p => {
          const price = Number(p.price);
          const discount = Number(p.discount);
          return {
            ...p,
            price,
            discount,
            stock: Number(p.stock),
            oldPrice: discount > 0 ? Math.round(price / (1 - discount / 100)) : price,
            rating: 4.8
          };
        }));
      })
      .catch(err => setError(err.message))
      .finally(() => setLoading(false));

    fetch(API + "auth.php", { credentials: "include" })
      .then(r => r.json())
      .then(data => { if (data.success) setUser(data.user); })
      .catch(() => {});
  }, []);

  const filteredProducts = products.filter(p =>
    (category === "All" || p.category === category) &&
    p.name.toLowerCase().includes(search.toLowerCase())
  );

  const cartCount = cart.reduce((sum, item) => sum + item.quantity, 0);
  const cartTotal = cart.reduce((sum, item) => {
    const p = products.find(product => product.id === item.id);
    return sum + (p ? p.price * item.quantity : 0);
  }, 0);

  const toggleWishlist = id => {
    setWishlist(current => current.includes(id)
      ? current.filter(item => item !== id)
      : [...current, id]);
  };

  const addToCart = (id, qty = 1) => {
    setCart(current => {
      const existing = current.find(item => item.id === id);
      if (existing) return current.map(item =>
        item.id === id ? { ...item, quantity: Math.min(item.quantity + qty, products.find(p => p.id === id)?.stock || 99) } : item
      );
      return [...current, { id, quantity: qty }];
    });
  };

  const changeCartQty = (id, change) => {
    setCart(current => current.map(item => {
      if (item.id !== id) return item;
      const max = products.find(p => p.id === id)?.stock || 99;
      return { ...item, quantity: Math.max(1, Math.min(max, item.quantity + change)) };
    }));
  };

  const openProduct = product => {
    setSelectedProduct(product);
    setQuantity(1);
  };

  const submitAuth = async e => {
    e.preventDefault();
    setAuthBusy(true);
    setAuthMessage("");
    try {
      const response = await fetch(API + "auth.php", {
        method: "POST",
        credentials: "include",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          action: registerMode ? "register" : "login",
          ...authForm
        })
      });
      const data = await response.json();
      if (!response.ok || !data.success) throw new Error(data.message || "Authentication failed.");
      setUser(data.user);
      setAuthMessage("");
      setPanel("account");
      setAuthForm({ name: "", email: "", phone: "", password: "" });
    } catch (err) {
      setAuthMessage(err.message);
    } finally {
      setAuthBusy(false);
    }
  };

  const logout = async () => {
    await fetch(API + "auth.php", {
      method: "POST",
      credentials: "include",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ action: "logout" })
    });
    setUser(null);
    setPanel("");
  };

  const loadOrders = async () => {
    try {
      const response = await fetch(API + "orders.php", { credentials: "include" });
      const data = await response.json();
      if (!response.ok || !data.success) throw new Error(data.message || "Unable to load orders.");
      setOrders(data.orders || []);
      setOrderMessage("");
    } catch (error) {
      setOrderMessage(error.message);
    }
  };

  const placeOrder = async e => {
    e.preventDefault();
    if (!user) {
      setOrderMessage("Please login before checkout.");
      setPanel("account");
      return;
    }
    setOrderBusy(true);
    setOrderMessage("");
    try {
      const response = await fetch(API + "orders.php", {
        method: "POST",
        credentials: "include",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ action: "place", ...checkoutForm, items: cart })
      });
      const data = await response.json();
      if (!response.ok || !data.success) throw new Error(data.message || "Order could not be placed.");
      setCart([]);
      await loadOrders();
      setTrackingOrderId(data.order_id);
      setOrderMessage("Order #" + data.order_id + " placed successfully!");
      setPanel("orders");
    } catch (error) {
      setOrderMessage(error.message);
    } finally {
      setOrderBusy(false);
    }
  };

  const buyNow = product => {
    addToCart(product.id, quantity);
    setSelectedProduct(null);
    setPanel("cart");
  };

  const money = value => "â‚¹" + Number(value).toLocaleString("en-IN");

  return (
    <div className="app">
      <div className="announcement">
        FREE SHIPPING ON ORDERS ABOVE â‚¹999 <span> | </span> THOUGHTFULLY MADE. BEAUTIFULLY CARRIED.
      </div>

      <header className="navbar">
        <button className="mobile-menu" aria-label="Open menu"><Menu /></button>
        <a className="logo" href="#">BagHub<span>.</span></a>
        <nav className="nav-links">
          <a href="#home">Home</a><a href="#categories">Categories</a>
          <a href="#products">Shop</a><a href="#about">About</a>
        </nav>
        <div className="nav-actions">
          <div className="search-box">
            <Search size={18} />
            <input placeholder="Search bags..." value={search} onChange={e => {
              setSearch(e.target.value);
              document.getElementById("products")?.scrollIntoView({ behavior: "smooth" });
            }} />
          </div>
          <button className="icon-button" aria-label="Wishlist" onClick={() => setPanel("wishlist")}>
            <Heart />{wishlist.length > 0 && <span className="count">{wishlist.length}</span>}
          </button>
          <button className="icon-button" aria-label="Account" onClick={() => { setPanel("account"); setAuthMessage(""); }}>
            <UserRound />
          </button>
          <button
            className="bh-orders-nav"
            onClick={() => {
              if (!user) {
                setAuthMessage("Please log in to view your orders.");
                setPanel("account");
              } else {
                setOrderMessage("");
                setTrackingOrderId(null);
                loadOrders();
                setPanel("orders");
              }
            }}
          >
            MY ORDERS
          </button>
          <button className="icon-button" aria-label="Shopping cart" onClick={() => setPanel("cart")}>
            <ShoppingBag />{cartCount > 0 && <span className="count">{cartCount}</span>}
          </button>
        </div>
      </header>

      <main>
        <section className="hero" id="home">
          <div className="hero-content">
            <p className="eyebrow">CARRY YOUR WORLD</p>
            <h1>Every journey<br />deserves a <em>beautiful</em><br />companion.</h1>
            <p className="hero-description">Discover bags that bring together timeless design, everyday comfort and thoughtful craftsmanship.</p>
            <a href="#products" className="primary-button">EXPLORE COLLECTION <ArrowRight size={17} /></a>
            <div className="hero-note"><span>01</span> NEW SEASON COLLECTION</div>
          </div>
          <div className="hero-image">
            <img src="https://images.unsplash.com/photo-1548036328-c9fa89d128fa?w=1200" alt="Elegant handbag collection" />
            <div className="image-label"><span>THE EVERYDAY EDIT</span><strong>Made to move with you.</strong></div>
          </div>
        </section>

        <section className="category-section section" id="categories">
          <div className="section-heading">
            <div><p className="eyebrow">FIND YOUR PERFECT FIT</p><h2>Shop by category</h2></div>
            <a href="#products" className="text-link">VIEW ALL <ArrowRight size={16} /></a>
          </div>
          <div className="category-grid">
            {categories.map(item => (
              <button className="category-card" key={item.name} onClick={() => {
                setCategory(item.name);
                document.getElementById("products")?.scrollIntoView({ behavior: "smooth" });
              }}>
                <div className="category-image"><img src={item.image} alt={item.name} /></div>
                <div className="category-name">{item.name}<ArrowRight size={16} /></div>
              </button>
            ))}
          </div>
        </section>

        <section className="products-section section" id="products">
          <div className="section-heading">
            <div><p className="eyebrow">CURATED FOR EVERYDAY</p><h2>Our collection</h2></div>
            <button className="text-link" onClick={() => { setCategory("All"); setSearch(""); }}>VIEW ALL <ArrowRight size={16} /></button>
          </div>
          <div className="filter-row">
            {["All", ...categories.map(item => item.name)].map(item => (
              <button key={item} className={`filter-chip ${category === item ? "active" : ""}`} onClick={() => setCategory(item)}>{item}</button>
            ))}
          </div>
          <div className="product-grid">
            {loading && <p className="empty-message">Loading products...</p>}
            {!loading && error && <p className="empty-message">{error}. Check XAMPP Apache and MySQL.</p>}
            {!loading && !error && filteredProducts.map(product => (
              <article className="product-card" key={product.id} onClick={() => openProduct(product)}>
                <div className="product-image">
                  <img src={product.image} alt={product.name} />
                  {product.discount > 0 && <span className="product-tag">{product.discount}% OFF</span>}
                  <button className={`wishlist-button ${wishlist.includes(product.id) ? "selected" : ""}`}
                    onClick={e => { e.stopPropagation(); toggleWishlist(product.id); }} aria-label="Add to wishlist">
                    <Heart size={19} fill={wishlist.includes(product.id) ? "currentColor" : "none"} />
                  </button>
                  <button className="quick-add" onClick={e => { e.stopPropagation(); addToCart(product.id); setPanel("cart"); }}
                    disabled={product.stock <= 0}>
                    {product.stock > 0 ? "ADD TO BAG" : "OUT OF STOCK"} <ShoppingBag size={15} />
                  </button>
                </div>
                <div className="product-info">
                  <p>{product.category}</p><h3>{product.name}</h3>
                  <div className="product-bottom">
                    <div><strong>{money(product.price)}</strong>{product.discount > 0 && <del>{money(product.oldPrice)}</del>}</div>
                    <span className="rating"><Star size={13} fill="currentColor" /> {product.rating}</span>
                  </div>
                  <p className="stock-info">{product.stock} in stock</p>
                </div>
              </article>
            ))}
            {!loading && !error && filteredProducts.length === 0 && <p className="empty-message">No products found. Try another search.</p>}
          </div>
        </section>

        <section className="feature-strip" id="about">
          <div><Truck /><h3>Free Shipping</h3><p>On orders above â‚¹999</p></div>
          <div><ShieldCheck /><h3>Secure Payments</h3><p>Safe and trusted checkout</p></div>
          <div><RefreshCw /><h3>Easy Returns</h3><p>Hassle-free shopping</p></div>
          <div><Headphones /><h3>Customer Support</h3><p>We're here to help</p></div>
        </section>

        <section className="newsletter">
          <p className="eyebrow">A LITTLE SOMETHING EXTRA</p><h2>Good things are worth carrying.</h2>
          <p>Discover everyday essentials designed to go places.</p>
          <a href="#products" className="primary-button">DISCOVER THE COLLECTION <ArrowRight size={16} /></a>
        </section>
      </main>

      <footer className="footer">
        <div className="footer-main">
          <div><a className="logo footer-logo" href="#">BagHub<span>.</span></a><p>Carry confidence. Carry comfort.<br />Carry your story.</p></div>
          <div><h4>EXPLORE</h4><a href="#home">Home</a><a href="#categories">Categories</a><a href="#products">Shop All</a></div>
          <div><h4>CUSTOMER CARE</h4><a href="#about">Shipping & Returns</a><a href="#about">Contact Us</a><a href="#about">FAQs</a></div>
          <div><h4>OUR PROMISE</h4><p>Thoughtful designs.<br />Everyday functionality.<br />Made for your journey.</p></div>
        </div>
        <div className="footer-bottom"><span>Â© 2026 BagHub. All rights reserved.</span><span>DESIGNED FOR EVERY JOURNEY.</span></div>
      </footer>

      {selectedProduct && (
        <div className="bh-overlay" onClick={() => setSelectedProduct(null)}>
          <div className="bh-product-modal" onClick={e => e.stopPropagation()}>
            <button className="bh-close" onClick={() => setSelectedProduct(null)}><X /></button>
            <img className="bh-detail-image" src={selectedProduct.image} alt={selectedProduct.name} />
            <div className="bh-detail-content">
              <p className="eyebrow">{selectedProduct.category}</p>
              <h2>{selectedProduct.name}</h2>
              <div className="bh-detail-price">{money(selectedProduct.price)} {selectedProduct.discount > 0 && <del>{money(selectedProduct.oldPrice)}</del>}</div>
              {selectedProduct.discount > 0 && <span className="bh-discount">{selectedProduct.discount}% discount</span>}
              <p>{selectedProduct.description}</p>
              <p className="bh-stock">{selectedProduct.stock > 0 ? `${selectedProduct.stock} items available` : "Out of stock"}</p>
              <div className="bh-quantity">
                <button onClick={() => setQuantity(q => Math.max(1, q - 1))}><Minus size={16} /></button>
                <strong>{quantity}</strong>
                <button onClick={() => setQuantity(q => Math.min(selectedProduct.stock, q + 1))}><Plus size={16} /></button>
              </div>
              <button className="bh-primary" disabled={selectedProduct.stock <= 0} onClick={() => {
                addToCart(selectedProduct.id, quantity); setSelectedProduct(null); setPanel("cart");
              }}>ADD TO BAG</button>
              <button className="bh-secondary" disabled={selectedProduct.stock <= 0} onClick={() => buyNow(selectedProduct)}>BUY NOW <ArrowRight size={16} /></button>
              <button className="bh-wish-link" onClick={() => toggleWishlist(selectedProduct.id)}>
                <Heart size={17} /> {wishlist.includes(selectedProduct.id) ? "Remove from wishlist" : "Add to wishlist"}
              </button>
            </div>
          </div>
        </div>
      )}

      {panel && (
        <div className="bh-overlay" onClick={() => setPanel("")}>
          <aside className="bh-drawer" onClick={e => e.stopPropagation()}>
            <div className="bh-drawer-head">
              <h2>{panel === "cart" ? "Your Shopping Bag" : panel === "wishlist" ? "Your Wishlist" : panel === "checkout" ? "Secure Checkout" : panel === "orders" ? "My Orders" : "My Account"}</h2>
              <button className="bh-close" onClick={() => setPanel("")}><X /></button>
            </div>

            {panel === "cart" && (
  <div className="bh-items">
    {cart.length === 0 ? (
      <div className="bh-empty">
        <ShoppingBag size={38} />
        <p>Your bag is waiting for something beautiful.</p>
        <button className="bh-primary" onClick={() => {
          setPanel("");
          document.getElementById("products")?.scrollIntoView({ behavior: "smooth" });
        }}>CONTINUE SHOPPING</button>
      </div>
    ) : (
      <>
        {cart.map(item => {
          const p = products.find(product => product.id === item.id);
          if (!p) return null;
          return (
            <div className="bh-line-item" key={item.id}>
              <img src={p.image} alt={p.name} />
              <div className="bh-line-info">
                <strong>{p.name}</strong>
                <span>{money(p.price)}</span>
                <div className="bh-quantity small">
                  <button onClick={() => changeCartQty(item.id, -1)}><Minus size={13} /></button>
                  <strong>{item.quantity}</strong>
                  <button onClick={() => changeCartQty(item.id, 1)}><Plus size={13} /></button>
                </div>
              </div>
              <button className="bh-remove" onClick={() => setCart(c => c.filter(x => x.id !== item.id))}>
                <Trash2 size={17} />
              </button>
            </div>
          );
        })}
        <div className="bh-cart-total">
          <span>Subtotal</span><strong>{money(cartTotal)}</strong>
        </div>
        <p className="bh-shipping-note">
          {cartTotal > 999 ? "You qualify for free delivery!" : `Add ${money(999 - cartTotal)} more for free delivery.`}
        </p>
        <button className="bh-primary" onClick={() => { if (!user) { setPanel("account"); setAuthMessage("Please log in to checkout."); } else { setCheckoutForm({ name: user.name || "", phone: user.phone || "", address: "", pincode: "" }); setOrderMessage(""); setPanel("checkout"); } }}>
          PROCEED TO CHECKOUT
        </button>
      </>
    )}
  </div>
)}
{panel === "wishlist" && (
              <div className="bh-items">
                {wishlist.length === 0 && <div className="bh-empty"><Heart size={38} /><p>Your wishlist is empty.</p></div>}
                {wishlist.map(id => {
                  const p = products.find(product => product.id === id);
                  if (!p) return null;
                  return <div className="bh-line-item" key={id}>
                    <img src={p.image} alt={p.name} />
                    <div className="bh-line-info"><strong>{p.name}</strong><span>{money(p.price)}</span>
                      <button className="bh-text-button" onClick={() => { addToCart(id); setPanel("cart"); }}>ADD TO BAG</button>
                    </div>
                    <button className="bh-remove" onClick={() => toggleWishlist(id)}><Trash2 size={17} /></button>
                  </div>;
                })}
              </div>
            )}

            {panel === "checkout" && (
              <form className="bh-auth-form" onSubmit={placeOrder}>
                <p>Enter your delivery details.</p>
                <input required placeholder="Full name" value={checkoutForm.name} onChange={e => setCheckoutForm({ ...checkoutForm, name: e.target.value })} />
                <input required inputMode="numeric" pattern="[0-9]{10}" maxLength="10" placeholder="10-digit phone number" value={checkoutForm.phone} onChange={e => setCheckoutForm({ ...checkoutForm, phone: e.target.value })} />
                <textarea required placeholder="Complete delivery address" value={checkoutForm.address} onChange={e => setCheckoutForm({ ...checkoutForm, address: e.target.value })} />
                <input required inputMode="numeric" pattern="[0-9]{6}" maxLength="6" placeholder="6-digit pincode" value={checkoutForm.pincode} onChange={e => setCheckoutForm({ ...checkoutForm, pincode: e.target.value })} />
                <div className="bh-cart-total"><span>Subtotal</span><strong>{money(cartTotal)}</strong></div>
                <div className="bh-cart-total"><span>Delivery</span><strong>{cartTotal > 999 ? "FREE" : money(60)}</strong></div>
                <div className="bh-cart-total"><span>Total</span><strong>{money(cartTotal + (cartTotal > 999 ? 0 : 60))}</strong></div>
                {orderMessage && <p className="bh-error">{orderMessage}</p>}
                <button className="bh-primary" disabled={orderBusy || !cart.length}>{orderBusy ? "PLACING ORDER..." : "PLACE ORDER"}</button>
              </form>
            )}

            {panel === "orders" && (
              <div className="bh-items">
                {orderMessage && <p>{orderMessage}</p>}
                {orders.length === 0 ? (
                  <div className="bh-empty"><ShoppingBag size={36} /><p>No orders found yet.</p></div>
                ) : orders.map(order => (
                  <div className="bh-line-item" key={order.id} style={{ display: "block", padding: "16px", borderBottom: "1px solid #e7e5df" }}>
                    <strong>Order #{order.id}</strong>
                    <p>{new Date(order.created_at).toLocaleDateString("en-IN")}</p>
                    <p>Status: <strong>{order.status}</strong></p>
                    {(order.items || []).map((item, index) => <p key={index}>{item.product_name} Ã— {item.quantity} â€” {money(Number(item.price) * Number(item.quantity))}</p>)}
                    <p><strong>Total: {money(order.total)}</strong></p>
                    <button className="bh-secondary" onClick={() => setTrackingOrderId(trackingOrderId === order.id ? null : order.id)}>
                      {trackingOrderId === order.id ? "HIDE TRACKING" : "TRACK ORDER"}
                    </button>
                    {trackingOrderId === order.id && (
                      <div style={{ marginTop: "12px", padding: "12px", background: "#f3f3ee" }}>
                        <strong>Order #{order.id} â€” {order.status}</strong>
                        <p>{order.status === "Pending" ? "Your order is confirmed and being prepared." : order.status === "Shipped" ? "Your order has been shipped." : order.status === "Delivered" ? "Your order has been delivered." : "This order has been cancelled."}</p>
                        <p>Delivery address: {order.address}, {order.pincode}</p>
                      </div>
                    )}
                  </div>
                ))}
                <button className="bh-secondary" onClick={loadOrders}>REFRESH ORDERS</button>
              </div>
            )}

            {panel === "account" && (
              user ? <div className="bh-account">
                <div className="bh-avatar"><UserRound size={30} /></div>
                <h3>{user.name}</h3><p>{user.email}</p>
                <div className="bh-account-row"><span>Phone</span><strong>{user.phone || "Not provided"}</strong></div>
                <div className="bh-account-row"><span>Customer ID</span><strong>#{user.id}</strong></div>
                <button className="bh-secondary" onClick={() => { setOrderMessage(""); setTrackingOrderId(null); loadOrders(); setPanel("orders"); }}>MY ORDERS / TRACK ORDER</button>
                <button className="bh-primary" onClick={logout}><LogOut size={16} /> LOG OUT</button>
              </div> :
              <form className="bh-auth-form" onSubmit={submitAuth}>
                <p>{registerMode ? "Create your BagHub customer account." : "Sign in to access your BagHub account."}</p>
                {registerMode && <input required placeholder="Full name" value={authForm.name} onChange={e => setAuthForm({ ...authForm, name: e.target.value })} />}
                <input required type="email" placeholder="Email address" value={authForm.email} onChange={e => setAuthForm({ ...authForm, email: e.target.value })} />
                {registerMode && <input placeholder="Phone number" value={authForm.phone} onChange={e => setAuthForm({ ...authForm, phone: e.target.value })} />}
                <input required type="password" minLength="6" placeholder="Password (minimum 6 characters)" value={authForm.password} onChange={e => setAuthForm({ ...authForm, password: e.target.value })} />
                {authMessage && <p className="bh-error">{authMessage}</p>}
                <button className="bh-primary" disabled={authBusy}>{authBusy ? "PLEASE WAIT..." : registerMode ? "CREATE ACCOUNT" : "LOG IN"}</button>
                <button type="button" className="bh-text-button" onClick={() => { setRegisterMode(!registerMode); setAuthMessage(""); }}>
                  {registerMode ? "Already have an account? Log in" : "New to BagHub? Create an account"}
                </button>
              </form>
            )}
          </aside>
        </div>
      )}
    </div>
  );
}


function App() {
  const isCustomerPage = window.location.pathname.replace(/\/$/, "") === "/customer";

  if (isCustomerPage) {
    return <CustomerApp />;
  }

  return (
    <main className="bh-gateway">
      <div className="bh-gateway-top">
        <span className="bh-gateway-logo">BAG<span>HUB</span></span>
        <span className="bh-gateway-tag">YOUR STYLE. YOUR JOURNEY.</span>
      </div>

      <section className="bh-gateway-content">
        <p className="bh-gateway-eyebrow">WELCOME TO BAGHUB</p>
        <h1>Everything you carry.<br /><span>Starts here.</span></h1>
        <p className="bh-gateway-description">
          Choose your access to continue to the BagHub experience.
        </p>

        <div className="bh-gateway-cards">
          <a className="bh-gateway-card" href="http://localhost/BagHub/admin/login.php">
            <div className="bh-gateway-icon">✦</div>
            <p className="bh-gateway-card-label">MANAGEMENT PORTAL</p>
            <h2>Admin Login</h2>
            <p>Manage products, categories, customers and orders from your dashboard.</p>
            <span className="bh-gateway-link">ENTER ADMIN PANEL <span>→</span></span>
          </a>

          <a className="bh-gateway-card bh-gateway-customer" href="/customer">
            <div className="bh-gateway-icon">◇</div>
            <p className="bh-gateway-card-label">SHOPPING PORTAL</p>
            <h2>Customer Login</h2>
            <p>Explore collections, discover bags and manage your shopping account.</p>
            <span className="bh-gateway-link">ENTER STORE <span>→</span></span>
          </a>
        </div>
      </section>

      <footer className="bh-gateway-footer">
        BAGHUB <span>·</span> CARRY YOUR WORLD
      </footer>
    </main>
  );
}

export default App;


