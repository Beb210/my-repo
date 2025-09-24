const express = require('express');
const router = express.Router();
const db = require('../db_config');

// Get all products
router.get('/products', async (req, res) => {
  try {
    const [products] = await db.execute('SELECT * FROM products');
    res.json(products);
  } catch (error) {
    res.status(500).json({ error: error.message });
  }
});

module.exports = router;