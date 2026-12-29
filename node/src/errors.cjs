'use strict';

class VismritApiError extends Error {
  constructor(message, statusCode = 0, code = null, payload = null) {
    super(message);
    this.name = 'VismritApiError';
    this.statusCode = statusCode;
    this.code = code;
    this.payload = payload;
  }
}

module.exports = { VismritApiError };
